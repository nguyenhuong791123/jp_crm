import os
import aiosmtplib
from email.mime.text import MIMEText
from fastapi import APIRouter, Depends, HTTPException, status
from sqlalchemy.ext.asyncio import AsyncSession
from sqlalchemy import select
from app.database import get_db
from app.models.email_log import EmailLog
from app.models.user import User
from app.schemas.email_log import EmailSendRequest, EmailLogOut
from app.core.security import get_current_user

router = APIRouter(prefix="/emails", tags=["メール"])

MAIL_HOST = os.environ.get("MAIL_HOST", "mailpit")
MAIL_PORT = int(os.environ.get("MAIL_PORT", "1025"))
MAIL_FROM = os.environ.get("MAIL_FROM_ADDRESS", "noreply@jprep.local")


@router.post("", response_model=EmailLogOut, status_code=status.HTTP_201_CREATED)
async def send_email(
    body: EmailSendRequest,
    db: AsyncSession = Depends(get_db),
    current_user: User = Depends(get_current_user),
):
    msg = MIMEText(body.body or "", "plain", "utf-8")
    msg["From"] = MAIL_FROM
    msg["To"] = body.to_address
    msg["Subject"] = body.subject

    try:
        await aiosmtplib.send(
            msg,
            hostname=MAIL_HOST,
            port=MAIL_PORT,
            start_tls=False,
        )
    except Exception as e:
        raise HTTPException(status_code=status.HTTP_502_BAD_GATEWAY, detail=f"メール送信に失敗しました: {e}")

    log = EmailLog(
        customer_id=body.customer_id,
        deal_id=body.deal_id,
        sent_by=current_user.id,
        to_address=body.to_address,
        subject=body.subject,
        body=body.body,
    )
    db.add(log)
    await db.commit()
    await db.refresh(log)
    return EmailLogOut.model_validate(log)


@router.get("", response_model=list[EmailLogOut])
async def list_emails(
    db: AsyncSession = Depends(get_db),
    _: User = Depends(get_current_user),
):
    result = await db.execute(select(EmailLog).order_by(EmailLog.id.desc()))
    return [EmailLogOut.model_validate(e) for e in result.scalars().all()]
