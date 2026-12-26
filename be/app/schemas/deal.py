from datetime import datetime, date
from decimal import Decimal
from pydantic import BaseModel
from app.schemas.customer import CustomerOut
from app.schemas.user import UserOut


class DealBase(BaseModel):
    title: str
    customer_id: int
    assigned_to: int | None = None
    stage: str = "prospecting"
    amount: Decimal | None = None
    expected_close_date: date | None = None
    probability: int | None = None
    description: str | None = None


class DealCreate(DealBase):
    pass


class DealUpdate(BaseModel):
    title: str | None = None
    customer_id: int | None = None
    assigned_to: int | None = None
    stage: str | None = None
    amount: Decimal | None = None
    expected_close_date: date | None = None
    probability: int | None = None
    description: str | None = None


class DealOut(DealBase):
    id: int
    customer: CustomerOut | None = None
    assignee: UserOut | None = None
    created_at: datetime
    updated_at: datetime

    model_config = {"from_attributes": True}
