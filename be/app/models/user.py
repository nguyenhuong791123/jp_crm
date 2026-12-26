from datetime import datetime
from sqlalchemy import Integer, String, Boolean, DateTime, func
from sqlalchemy.orm import Mapped, mapped_column, relationship
from app.database import Base


class User(Base):
    __tablename__ = "users"

    id: Mapped[int] = mapped_column(Integer, primary_key=True, autoincrement=True)
    name: Mapped[str] = mapped_column(String(100), nullable=False)
    email: Mapped[str] = mapped_column(String(200), nullable=False, unique=True)
    hashed_password: Mapped[str] = mapped_column(String(200), nullable=False)
    role: Mapped[str] = mapped_column(String(20), nullable=False, default="member")
    is_active: Mapped[bool] = mapped_column(Boolean, nullable=False, default=True)
    created_at: Mapped[datetime] = mapped_column(DateTime(timezone=True), server_default=func.now())
    updated_at: Mapped[datetime] = mapped_column(DateTime(timezone=True), server_default=func.now(), onupdate=func.now())

    customers: Mapped[list["Customer"]] = relationship("Customer", back_populates="creator", foreign_keys="Customer.created_by")  # noqa: F821
    deals: Mapped[list["Deal"]] = relationship("Deal", back_populates="assignee", foreign_keys="Deal.assigned_to")  # noqa: F821
    activities: Mapped[list["Activity"]] = relationship("Activity", back_populates="user")  # noqa: F821
    email_logs: Mapped[list["EmailLog"]] = relationship("EmailLog", back_populates="sender")  # noqa: F821
