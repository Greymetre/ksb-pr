# FieldKonnect Outbound API: Employee Expenses

**Audience:** Duke Odoo development team
**Direction:** Odoo reads data from FieldKonnect
**Version:** 1 (23 December 2026)

Same base URL, key and headers as the attendance API (see [attendance-api.md](attendance-api.md), section 1).

## 1. When data is available

Live. An expense appears in this API as soon as an employee or the CRM creates it. Managers and accounts then check, approve, reject or hold it in FieldKonnect, so an expense's `status` and `approve_amount` can change after you first read it.

### Recommended sync: pull changes with `updated_since`

1. First run: call `GET /expenses` without `updated_since` and read all pages. This loads every expense.
2. Store the largest `updated_at` you received.
3. Every few minutes (for example every 15 minutes), call `GET /expenses?updated_since=<stored value>` and read all pages. You get every expense that was **created or changed** at or after that time: new expenses, status changes, amount changes and new bills.
4. Upsert each record by `expense_id`, then store the new largest `updated_at`.

Records are sorted by `updated_at`, oldest first. `updated_since` is inclusive, so you may receive the last record of the previous run again. Upserting by `expense_id` handles that.

An expense deleted in FieldKonnect is removed completely. It no longer appears, and `updated_since` cannot report the deletion. To find deletions, re-read a date range (`from_date` / `to_date`) and treat an `expense_id` that is missing as deleted.

## 2. Get expenses

`GET /expenses`

| Query param | Required | Meaning |
|---|---|---|
| updated_since | No | Date-time, e.g. `2026-12-23 09:30:00` (IST) or ISO 8601 with offset. Only expenses created or changed at or after this time. |
| from_date | No | `YYYY-MM-DD`. Expense date on or after this day. |
| to_date | No | `YYYY-MM-DD`. Expense date on or before this day. |
| status | No | `Pending`, `Approved`, `Rejected`, `Checked`, `Checked By Reporting` or `Hold` |
| employee_code | No | Only this employee |
| expense_id | No | Only this expense |
| page | No (default 1) | Page number |
| page_size | No (default 50) | 1 to 200 |

Read all pages until `pagination.has_next` is `false`.

### 2.1 Record fields

One record per expense claim. Upsert key: `expense_id`.

| Field | Type | Meaning |
|---|---|---|
| expense_id | integer | FieldKonnect expense ID |
| expense_date | date \| null | Day the expense is for, `YYYY-MM-DD` |
| status | string | `Pending`, `Approved`, `Rejected`, `Checked`, `Checked By Reporting` or `Hold` (see 2.2) |
| employee.code | string \| null | Employee code. `null` if the employee has no code in FieldKonnect. |
| employee.name | string \| null | Employee name |
| employee.designation | string \| null | Designation |
| employee.grade | string \| null | Payroll grade, e.g. `DGM, AGM & Zonal Manager` |
| employee.reporting_manager | string \| null | Reporting manager name(s), comma separated |
| employee.branch | string \| null | Branch |
| employee.zone | string \| null | Zone |
| expense_type.id | integer \| null | FieldKonnect expense type ID |
| expense_type.name | string \| null | e.g. `Motorcycle / Any Two Wheeler` |
| expense_type.allowance_type | string \| null | `Travelling` or `Daily` |
| rate | number \| null | Rate per km for travelling types |
| claim_amount | number \| null | Amount claimed by the employee |
| approve_amount | number \| null | Amount approved. `null` until approved, and for rejected expenses. |
| from_location | string \| null | Travel start (travelling types) |
| to_location | string \| null | Travel end (travelling types) |
| night_halt | boolean | `true` if the employee stayed overnight |
| start_km | number \| null | Odometer start |
| stop_km | number \| null | Odometer end |
| total_km | number \| null | Kilometres claimed |
| note | string \| null | Employee's note |
| remark | string \| null | Remark from the checker or approver |
| action_by | string \| null | Name of the user who last checked, approved or rejected it |
| attachments | array | Bills: `file_name`, `mime_type`, `url` (public link to the file). Empty if no bill was uploaded. |
| created_at | datetime | When the expense was created, `YYYY-MM-DD HH:MM:SS` |
| updated_at | datetime | Last change to the expense or its bills, `YYYY-MM-DD HH:MM:SS`. Use this for `updated_since`. |
| time_zone | string | `Asia/Kolkata` |

### 2.2 Status flow

| status | Meaning |
|---|---|
| Pending | Submitted, not yet reviewed |
| Checked By Reporting | Checked by the reporting manager |
| Checked | Checked by accounts |
| Hold | Put on hold |
| Approved | Final approval. `approve_amount` is the amount to pay. |
| Rejected | Rejected. `approve_amount` is `null`. |

Only `Approved` is final for payment. Other statuses can still change.

### 2.3 Example

`GET /expenses?updated_since=2026-12-23 00:00:00`

```json
{
  "success": true,
  "message": "Records fetched successfully",
  "data": [
    {
      "expense_id": 470,
      "expense_date": "2026-08-01",
      "status": "Approved",
      "employee": {
        "code": "42592",
        "name": "Ramesh Kumar",
        "designation": "Dy. Manager",
        "grade": "Dy. Manager & Asst. Manager (Dy. DM & Asst. DM)",
        "reporting_manager": "Suresh Sharma",
        "branch": "Jaipur",
        "zone": "North"
      },
      "expense_type": {
        "id": 3,
        "name": "Motorcycle / Any Two Wheeler",
        "allowance_type": "Travelling"
      },
      "rate": 2.55,
      "claim_amount": 28,
      "approve_amount": 28,
      "from_location": "Jaipur",
      "to_location": "Sanganer",
      "night_halt": false,
      "start_km": 10450,
      "stop_km": 10461,
      "total_km": 11,
      "note": null,
      "remark": null,
      "action_by": "Accounts User",
      "attachments": [
        {
          "file_name": "bill.jpg",
          "mime_type": "image/jpeg",
          "url": "https://duke.fieldkonnect.in/storage/1234/bill.jpg"
        }
      ],
      "created_at": "2026-12-23 10:05:11",
      "updated_at": "2026-12-23 12:40:02",
      "time_zone": "Asia/Kolkata"
    }
  ],
  "pagination": { "page": 1, "page_size": 50, "total_records": 1, "total_pages": 1, "has_next": false },
  "correlation_id": "..."
}
```

## 3. Errors

| HTTP | code | When |
|---|---|---|
| 400 | VALIDATION_ERROR | `updated_since` is not a date-time, `from_date` / `to_date` is not `YYYY-MM-DD`, or `status` is not one of the values above |
| 401 | UNAUTHORIZED | `X-API-Key` missing, wrong or revoked |
| 429 | — | More than 60 requests per minute |
