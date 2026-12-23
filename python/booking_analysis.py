import argparse
import datetime
import os
import sys

try:
    import mysql.connector
except ImportError:
    mysql_connector = None
else:
    mysql_connector = mysql.connector


def main():
    parser = argparse.ArgumentParser(description="تحليل حجوزات مشروع موعدك")
    parser.add_argument("--host", default=os.getenv("DB_HOST", "127.0.0.1"))
    parser.add_argument("--database", default=os.getenv("DB_NAME", "smart_booking"))
    parser.add_argument("--user", default=os.getenv("DB_USER", "root"))
    parser.add_argument("--password", default=os.getenv("DB_PASS", ""))
    args = parser.parse_args()

    if mysql_connector is None:
        print("المكتبة mysql.connector غير مثبتة. نفّذ: py -m pip install mysql-connector-python")
        return 2

    connection = mysql_connector.connect(host=args.host, database=args.database,
                                         user=args.user, password=args.password)
    cursor = connection.cursor(dictionary=True)
    cursor.execute("""
        SELECT HOUR(start_time) AS hour_of_day, COUNT(*) AS requests
        FROM appointments
        WHERE appointment_date >= DATE_SUB(CURDATE(), INTERVAL 90 DAY)
        GROUP BY HOUR(start_time)
        ORDER BY requests DESC
    """)
    rows = cursor.fetchall()
    print("ملخص تحليل أوقات الذروة:")
    if not rows:
        print("- لا توجد حجوزات كافية لتقدير أوقات الذروة.")
    else:
        for row in rows[:5]:
            hour = int(row["hour_of_day"])
            print(f"- الساعة {hour:02d}:00: عدد الطلبات {int(row['requests'])}")
    print("ملاحظة: هذا تحليل إحصائي تقديري مبني على بيانات الحجوزات السابقة.")
    cursor.close()
    connection.close()
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
