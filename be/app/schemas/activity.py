from datetime import datetime
from pydantic import BaseModel


class ActivityBase(BaseModel):
    deal_id: int | None = None
    customer_id: int | None = None
    type: str
    subject: str
    body: str | None = None
    scheduled_at: datetime | None = None


class ActivityCreate(ActivityBase):
    pass


class ActivityOut(ActivityBase):
    id: int
    user_id: int
    completed_at: datetime | None = None
    created_at: datetime

    model_config = {"from_attributes": True}
