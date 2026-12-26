from datetime import datetime, date
from decimal import Decimal
from sqlalchemy import Integer, String, Text, DateTime, Date, Numeric, ForeignKey, func
from sqlalchemy.orm import Mapped, mapped_column, relationship
from app.database import Base


class Deal(Base):
    __tablename__ = "deals"

    id: Mapped[int] = mapped_column(Integer, primary_key=True, autoincrement=True)
    title: Mapped[str] = mapped_column(String(200), nullable=False)
    customer_id: Mapped[int] = mapped_column(Integer, ForeignKey("customers.id"), nullable=False)
    assigned_to: Mapped[int | None] = mapped_column(Integer, ForeignKey("users.id"), nullable=True)
    stage: Mapped[str] = mapped_column(String(50), nullable=False, default="prospecting")
    amount: Mapped[Decimal | None] = mapped_column(Numeric(15, 2), nullable=True)
    expected_close_date: Mapped[date | None] = mapped_column(Date, nullable=True)
    probability: Mapped[int | None] = mapped_column(Integer, nullable=True)
    description: Mapped[str | None] = mapped_column(Text, nullable=True)
    created_at: Mapped[datetime] = mapped_column(DateTime(timezone=True), server_default=func.now())
    updated_at: Mapped[datetime] = mapped_column(DateTime(timezone=True), server_default=func.now(), onupdate=func.now())

    customer: Mapped["Customer"] = relationship("Customer", back_populates="deals", lazy="selectin")  # noqa: F821
    assignee: Mapped["User | None"] = relationship("User", back_populates="deals", foreign_keys=[assigned_to], lazy="selectin")  # noqa: F821
    activities: Mapped[list["Activity"]] = relationship("Activity", back_populates="deal")  # noqa: F821
    email_logs: Mapped[list["EmailLog"]] = relationship("EmailLog", back_populates="deal")  # noqa: F821
