from fastapi import FastAPI, Request
from fastapi.responses import JSONResponse
from fastapi.middleware.cors import CORSMiddleware
import os

from app.routers import auth, users, customers, deals, activities, emails, health

app = FastAPI(title="J PREP CRM API", version="1.0.0")

CORS_ORIGINS = os.environ.get(
    "CORS_ALLOWED_ORIGINS",
    "http://localhost:3000,http://localhost:5174"
).split(",")

app.add_middleware(
    CORSMiddleware,
    allow_origins=CORS_ORIGINS,
    allow_credentials=True,
    allow_methods=["*"],
    allow_headers=["*"],
)

app.include_router(health.router)
app.include_router(auth.router, prefix="/api")
app.include_router(users.router, prefix="/api")
app.include_router(customers.router, prefix="/api")
app.include_router(deals.router, prefix="/api")
app.include_router(activities.router, prefix="/api")
app.include_router(emails.router, prefix="/api")


@app.get("/")
async def root():
    return {"message": "J PREP CRM API"}
