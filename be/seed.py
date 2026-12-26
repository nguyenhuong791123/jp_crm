import asyncio
import os
from datetime import date, datetime, timezone
from sqlalchemy.ext.asyncio import create_async_engine, async_sessionmaker, AsyncSession
from sqlalchemy import select, text
from app.core.security import hash_password

DB_URL = (
    f"postgresql+asyncpg://{os.environ['DB_USERNAME']}:{os.environ['DB_PASSWORD']}"
    f"@{os.environ['DB_HOST']}:{os.environ.get('DB_PORT', '5432')}/{os.environ['DB_DATABASE']}"
)

engine = create_async_engine(DB_URL, echo=False)
SessionLocal = async_sessionmaker(engine, class_=AsyncSession, expire_on_commit=False)


async def main():
    async with SessionLocal() as db:
        # 既にシードが入っている場合はスキップ
        result = await db.execute(text("SELECT COUNT(*) FROM users"))
        count = result.scalar()
        if count and count > 0:
            print("シードデータは既に存在します。スキップします。")
            return

        from app.models.user import User
        from app.models.customer import Customer
        from app.models.deal import Deal
        from app.models.activity import Activity

        # ユーザー
        admin = User(
            name="管理者 太郎",
            email="admin@jprep.local",
            hashed_password=hash_password("admin1234"),
            role="admin",
            is_active=True,
        )
        member1 = User(
            name="営業 花子",
            email="hanako@jprep.local",
            hashed_password=hash_password("member1234"),
            role="member",
            is_active=True,
        )
        member2 = User(
            name="営業 次郎",
            email="jiro@jprep.local",
            hashed_password=hash_password("member1234"),
            role="member",
            is_active=True,
        )
        db.add_all([admin, member1, member2])
        await db.flush()

        # 顧客
        customers_data = [
            Customer(
                company_name="株式会社テックジャパン",
                contact_name="田中 一郎",
                email="tanaka@tech-japan.co.jp",
                phone="03-1234-5678",
                industry="IT・ソフトウェア",
                address="東京都渋谷区神南1-1-1",
                status="active",
                notes="大手SIer。毎年研修を発注している優良顧客。",
                created_by=admin.id,
            ),
            Customer(
                company_name="グローバル商事株式会社",
                contact_name="佐藤 美咲",
                email="sato@global-shoji.co.jp",
                phone="06-9876-5432",
                industry="商社",
                address="大阪府大阪市北区梅田2-2-2",
                status="active",
                notes="英語研修の需要が高い。",
                created_by=member1.id,
            ),
            Customer(
                company_name="フューチャーエデュケーション",
                contact_name="鈴木 健太",
                email="suzuki@future-edu.jp",
                phone="052-111-2222",
                industry="教育",
                address="愛知県名古屋市中区栄3-3-3",
                status="active",
                notes="eラーニング導入を検討中。",
                created_by=member2.id,
            ),
            Customer(
                company_name="サクラ製薬株式会社",
                contact_name="山田 恵子",
                email="yamada@sakura-pharma.co.jp",
                phone="03-5555-6666",
                industry="製薬・医療",
                address="東京都文京区後楽1-4-14",
                status="active",
                notes="コンプライアンス研修を重視。",
                created_by=admin.id,
            ),
            Customer(
                company_name="オーシャンロジスティクス",
                contact_name="中村 浩二",
                email="nakamura@ocean-logi.com",
                phone="045-333-4444",
                industry="物流・運輸",
                address="神奈川県横浜市中区本町4-4-4",
                status="inactive",
                notes="予算縮小により一時停止。",
                created_by=member1.id,
            ),
        ]
        db.add_all(customers_data)
        await db.flush()

        c1, c2, c3, c4, c5 = customers_data

        # 商談
        deals_data = [
            Deal(
                title="テックジャパン 2025年度 ビジネス英語研修",
                customer_id=c1.id,
                assigned_to=member1.id,
                stage="proposal",
                amount=3500000,
                expected_close_date=date(2025, 3, 31),
                probability=70,
                description="50名規模のビジネス英語研修。オンライン・オフライン混合形式を提案中。",
            ),
            Deal(
                title="グローバル商事 管理職向け英会話コース",
                customer_id=c2.id,
                assigned_to=member1.id,
                stage="negotiation",
                amount=1200000,
                expected_close_date=date(2025, 2, 28),
                probability=85,
                description="管理職15名向けの1on1英会話コース。",
            ),
            Deal(
                title="フューチャーエデュケーション eラーニングライセンス",
                customer_id=c3.id,
                assigned_to=member2.id,
                stage="prospecting",
                amount=800000,
                expected_close_date=date(2025, 6, 30),
                probability=30,
                description="年間ライセンス契約の可能性を探る段階。",
            ),
            Deal(
                title="サクラ製薬 グローバル人材育成プログラム",
                customer_id=c4.id,
                assigned_to=member2.id,
                stage="closed_won",
                amount=5000000,
                expected_close_date=date(2024, 12, 31),
                probability=100,
                description="海外赴任者向けの集中英語研修。受注確定。",
            ),
            Deal(
                title="テックジャパン TOEIC団体受験",
                customer_id=c1.id,
                assigned_to=member1.id,
                stage="qualification",
                amount=600000,
                expected_close_date=date(2025, 4, 30),
                probability=50,
                description="社員100名のTOEIC団体受験の手配。",
            ),
        ]
        db.add_all(deals_data)
        await db.flush()

        d1, d2, d3, d4, d5 = deals_data

        # 活動
        now = datetime.now(timezone.utc)
        activities_data = [
            Activity(
                deal_id=d1.id,
                customer_id=c1.id,
                user_id=member1.id,
                type="call",
                subject="提案内容の確認電話",
                body="田中様と30分間電話。研修内容・スケジュールについて詳しく説明。先方は前向きな反応。",
                scheduled_at=now,
                completed_at=now,
            ),
            Activity(
                deal_id=d2.id,
                customer_id=c2.id,
                user_id=member1.id,
                type="meeting",
                subject="見積書説明の訪問",
                body="佐藤様と対面にて見積書を説明。値引き交渉あり。来週再度打合せ予定。",
                scheduled_at=now,
                completed_at=now,
            ),
            Activity(
                deal_id=d3.id,
                customer_id=c3.id,
                user_id=member2.id,
                type="email",
                subject="サービス紹介資料の送付",
                body="eラーニングサービスのパンフレットをメール送付。返信待ち。",
                scheduled_at=now,
            ),
            Activity(
                deal_id=d4.id,
                customer_id=c4.id,
                user_id=member2.id,
                type="meeting",
                subject="契約締結の打合せ",
                body="契約書に署名完了。プログラム開始日は2025年2月1日に決定。",
                scheduled_at=now,
                completed_at=now,
            ),
            Activity(
                customer_id=c5.id,
                user_id=admin.id,
                type="call",
                subject="近況確認の電話",
                body="中村様に近況確認。予算状況が改善次第、再開したいとのこと。",
                scheduled_at=now,
                completed_at=now,
            ),
        ]
        db.add_all(activities_data)
        await db.commit()

        print("シードデータの投入が完了しました。")
        print("デモアカウント:")
        print("  管理者: admin@jprep.local / admin1234")
        print("  メンバー: hanako@jprep.local / member1234")
        print("  メンバー: jiro@jprep.local / member1234")


if __name__ == "__main__":
    asyncio.run(main())
