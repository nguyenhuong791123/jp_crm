from datetime import datetime
from pydantic import BaseModel


class EmailSendRequest(BaseModel):
    customer_id: int | None = None
    deal_id: int | None = None
    to_address: str
    subject: str
    body: str


class EmailLogOut(BaseModel):
    id: int
    customer_id: int | None = None
    deal_id: int | None = None
    sent_by: int
    to_address: str
    subject: str
    body: str | None = None
    sent_at: datetime

    model_config = {"from_attributes": True}
