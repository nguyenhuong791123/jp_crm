from datetime import datetime
from pydantic import BaseModel, EmailStr


class CustomerBase(BaseModel):
    company_name: str
    contact_name: str | None = None
    email: str | None = None
    phone: str | None = None
    industry: str | None = None
    address: str | None = None
    status: str = "active"
    notes: str | None = None


class CustomerCreate(CustomerBase):
    pass


class CustomerUpdate(BaseModel):
    company_name: str | None = None
    contact_name: str | None = None
    email: str | None = None
    phone: str | None = None
    industry: str | None = None
    address: str | None = None
    status: str | None = None
    notes: str | None = None


class CustomerOut(CustomerBase):
    id: int
    created_by: int | None = None
    created_at: datetime
    updated_at: datetime

    model_config = {"from_attributes": True}
