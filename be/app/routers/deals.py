from fastapi import APIRouter, Depends, HTTPException, status
from sqlalchemy.ext.asyncio import AsyncSession
from sqlalchemy import select
from sqlalchemy.orm import selectinload
from app.database import get_db
from app.models.deal import Deal
from app.models.user import User
from app.schemas.deal import DealCreate, DealUpdate, DealOut
from app.core.security import get_current_user

router = APIRouter(prefix="/deals", tags=["商談"])


@router.get("", response_model=list[DealOut])
async def list_deals(
    db: AsyncSession = Depends(get_db),
    _: User = Depends(get_current_user),
):
    result = await db.execute(
        select(Deal)
        .options(selectinload(Deal.customer), selectinload(Deal.assignee))
        .order_by(Deal.id)
    )
    return [DealOut.model_validate(d) for d in result.scalars().all()]


@router.post("", response_model=DealOut, status_code=status.HTTP_201_CREATED)
async def create_deal(
    body: DealCreate,
    db: AsyncSession = Depends(get_db),
    _: User = Depends(get_current_user),
):
    deal = Deal(**body.model_dump())
    db.add(deal)
    await db.commit()
    result = await db.execute(
        select(Deal)
        .options(selectinload(Deal.customer), selectinload(Deal.assignee))
        .where(Deal.id == deal.id)
    )
    return DealOut.model_validate(result.scalar_one())


@router.get("/{deal_id}", response_model=DealOut)
async def get_deal(
    deal_id: int,
    db: AsyncSession = Depends(get_db),
    _: User = Depends(get_current_user),
):
    result = await db.execute(
        select(Deal)
        .options(selectinload(Deal.customer), selectinload(Deal.assignee))
        .where(Deal.id == deal_id)
    )
    deal = result.scalar_one_or_none()
    if deal is None:
        raise HTTPException(status_code=status.HTTP_404_NOT_FOUND, detail="商談が見つかりません")
    return DealOut.model_validate(deal)


@router.put("/{deal_id}", response_model=DealOut)
async def update_deal(
    deal_id: int,
    body: DealUpdate,
    db: AsyncSession = Depends(get_db),
    _: User = Depends(get_current_user),
):
    result = await db.execute(
        select(Deal)
        .options(selectinload(Deal.customer), selectinload(Deal.assignee))
        .where(Deal.id == deal_id)
    )
    deal = result.scalar_one_or_none()
    if deal is None:
        raise HTTPException(status_code=status.HTTP_404_NOT_FOUND, detail="商談が見つかりません")
    for field, value in body.model_dump(exclude_none=True).items():
        setattr(deal, field, value)
    await db.commit()
    result2 = await db.execute(
        select(Deal)
        .options(selectinload(Deal.customer), selectinload(Deal.assignee))
        .where(Deal.id == deal_id)
    )
    return DealOut.model_validate(result2.scalar_one())


@router.delete("/{deal_id}", status_code=status.HTTP_204_NO_CONTENT)
async def delete_deal(
    deal_id: int,
    db: AsyncSession = Depends(get_db),
    _: User = Depends(get_current_user),
):
    result = await db.execute(select(Deal).where(Deal.id == deal_id))
    deal = result.scalar_one_or_none()
    if deal is None:
        raise HTTPException(status_code=status.HTTP_404_NOT_FOUND, detail="商談が見つかりません")
    await db.delete(deal)
    await db.commit()
