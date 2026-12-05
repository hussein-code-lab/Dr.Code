<div align="center">

# Dr.Code — Clinic Management, EMR & Patient Automation Platform
### نظام د. كود المتكامل لإدارة العيادات الطبية والملف الطبي الإلكتروني وأتمتة التواصل

**د. كود (Dr.Code)** هو نظام متكامل **بنسخة مستقلة لعيادة طبيب واحد (Single-Clinic / Solo-Doctor Standalone)** مصمّم خصيصاً للسوق المصري والعربي؛ يجمع بين بوابة الحجز الإلكتروني، إدارة الطابور وشاشة الانتظار الحية للتلفزيون مع النداء الصوتي باللغة العربية، الصلاحيات الدقيقة وسجل المراجعة، الفوترة متعددة الخدمات وإغلاق الورديات، الملف الطبي الإلكتروني المتعمق (التنبيهات الحرجة، العلامات الحيوية، قوالب الروشتات، ومرفقات التحاليل الخاصة)، وأتمتة رسائل واتساب عبر **Meta Cloud API**.

<p>
  <img src="https://img.shields.io/badge/PHP-8.4-777BB4?style=for-the-badge&logo=php&logoColor=white" alt="PHP 8.4">
  <img src="https://img.shields.io/badge/Laravel-13.x-FF2D20?style=for-the-badge&logo=laravel&logoColor=white" alt="Laravel 13">
  <img src="https://img.shields.io/badge/Filament-5.x-FDAE4B?style=for-the-badge&logo=filament&logoColor=black" alt="Filament 5">
  <img src="https://img.shields.io/badge/Tailwind_CSS-4.x-06B6D4?style=for-the-badge&logo=tailwindcss&logoColor=white" alt="Tailwind CSS 4">
  <img src="https://img.shields.io/badge/Pest-5.x_(40_Tests)-7F52FF?style=for-the-badge&logo=pest&logoColor=white" alt="Pest 5">
  <img src="https://img.shields.io/badge/License-MIT-10B981?style=for-the-badge" alt="MIT License">
</p>

[Overview](#-overview) • [Architecture & Stack](#-tech-stack--architecture) • [Core Modules](#-core-modules) • [Routes](#-routes-overview) • [Installation](#-installation--setup) • [Demo Credentials](#-demo-credentials) • [Testing](#-quality--testing)

</div>

---

## Overview

**Dr.Code** is a full-stack Arabic RTL **single-clinic, solo-doctor standalone** management system built for real-world clinical operations in Egypt and the MENA region (deployed as an isolated instance per clinic, not a multi-tenant SaaS). It unifies front-desk reception, financial control, doctor EMR workflows, live waiting room displays, and automated WhatsApp patient communication into a single audited platform:

1. **Patients** book appointments online in seconds, receive automatic WhatsApp confirmations and day-before reminders, print cryptographically signed booking tickets, track or cancel bookings online, follow their live queue number on the clinic's TV display, and receive their Cairo-styled Arabic PDF prescriptions via WhatsApp.
2. **Receptionists** manage patients, daily queues, schedule capacity limits, multi-service billing with partial payments, petty cash expenses, and daily cash shift closings—while remaining strictly isolated from medical diagnoses, clinical alerts, prescriptions, and lab attachments.
3. **Doctors** examine patients with an instant red Clinical Alert Banner (drug allergies, chronic diseases, pregnancy/lactation), track vitals with trend charts, apply reusable prescription & diagnosis macros in one click, save live prescriptions as templates, and securely inspect private lab/radiology attachments.
4. **Accountants & Clinic Directors** review multi-service invoices, partial balances, expenses, cash shift Z-Reports (expected vs. actual cash variance), and a read-only Activity Audit Log tracking every sensitive mutation and its actor.

---

## Tech Stack & Architecture

| Layer | Implementation |
| :--- | :--- |
| **Runtime & Framework** | PHP `8.4`, Laravel `13.x`, MySQL `8.0+` |
| **Admin Panel** | Filament `v5` using dedicated `auth:admin` guard (`App\Models\Admin`), Cairo Arabic RTL theme |
| **Frontend** | Blade, Tailwind CSS `4`, Vite `8`, Web Audio API (TV display chime) |
| **RBAC & Security** | `spatie/laravel-permission` (`^8.5`, `admin` guard) + 18 dedicated Laravel Policies |
| **Audit Trail** | `spatie/laravel-activitylog` (`^5.1`, `logOnlyDirty`, `causer` bound to `admin` guard) |
| **PDF Generation** | `carlos-meneses/laravel-mpdf` + `mPDF` with Arabic RTL Cairo templates (A5 Prescriptions, A5 Invoices, A4 Cash Shift Z-Reports) |
| **WhatsApp Integration** | Meta WhatsApp Cloud API (`v21.0`) via queued jobs (`ShouldQueue`), `Http::withToken()->retry(3, ...)` |
| **Private File Storage** | Laravel `local` disk (`storage/app/private/medical-attachments/{patient_id}/`) served only via authorized controllers |
| **Testing & Style** | Pest `v5` (40 feature/unit tests, 361 assertions) + Laravel Pint |

### Architectural Principles

- **Strict Action Pattern (`App\Actions\*`):** Zero business calculation, billing, shift reconciliation, or capacity validation inside Filament Resources or Controllers. All write operations are isolated into single-responsibility Action classes:
  - `App\Actions\Billing\`: `CreateOrUpdateInvoiceAction`, `RecordPaymentAction`
  - `App\Actions\Finance\`: `OpenCashShiftAction`, `CloseCashShiftAction`, `RecordExpenseAction`
  - `App\Actions\Scheduling\`: `ValidateBookingAvailabilityAction`
  - `App\Actions\Medical\`: `UpdatePatientClinicalAlertsAction`, `RecordPatientVitalsAction`, `ApplyPrescriptionTemplateAction`, `SavePrescriptionAsTemplateAction`, `UploadMedicalAttachmentAction`
  - `App\Actions\Communication\`: `SendBookingConfirmationAction`, `SendPrescriptionWhatsAppAction`, `NotifyUpcomingQueuePatientsAction`, `RetryWhatsappLogAction`, `SendTestWhatsAppMessageAction`
  - `App\Actions\Queue\`: `CallNextPatientAction`, `MarkPatientNoShowAction`, `GetLiveWaitingRoomStateAction`
  - Core booking/visit flow: `BookAppointmentAction`, `CreateOnlineBookingAction`, `CheckInPatientAction`, `StartConsultationAction`, `CompleteConsultationAction`, `CollectAppointmentFeeAction`, `GeneratePatientCodeAction`
- **Concurrency & Financial Integrity:** Queue numbering, invoice balance updates, payment settlements, cash shift opening/closing, and appointment status transitions execute inside `DB::transaction()` with row-level `lockForUpdate()`.
- **Strict Medical Privacy Enforcement:** Clinical alerts, patient vitals, prescriptions, prescription templates, and medical attachments are protected at three layers—Filament visibility, Laravel Policies (`403 Forbidden`), and private disk streaming (`storage/app/private`).

---

## Core Modules

### Phase 1 — Financial Control, RBAC & Schedule Capacity
- **Role-Based Access Control (4 Roles):**
  - `super_admin`: Full platform control, settings, and exclusive read-only access to `ActivityLogResource`.
  - `doctor`: Queue management, EMR consultations, vitals, clinical alerts, prescriptions, prescription templates, private medical attachments, schedules, and emergency capacity override (`override_booking_capacity`). Blocked from editing/deleting invoices or cash shifts.
  - `receptionist`: Patients (basic profile only), appointments, multi-service billing, partial payments, cash shifts, petty cash expenses, waiting room display, and WhatsApp logs (prescription payload masked). **Strictly blocked** from diagnoses, clinical alerts, vitals, prescriptions, and medical attachments.
  - `accountant`: Read-only invoices and payments, service catalog, expenses, and cash shift verification/Z-Reports. **Strictly blocked** from EMR, appointments, WhatsApp logs, and activity logs.
- **Audit Log (`ActivityLogResource`):** Automatic dirty-attribute logging (`old` vs. `attributes`) with actor (`causer`) on `Invoice`, `InvoiceItem`, `Payment`, `Expense`, `CashShift`, `Appointment`, `Prescription`, `Patient` (clinical fields), `PatientVitals`, `PrescriptionTemplate`, `MedicalAttachment`, and `WhatsappLog`.
- **Multi-Service Billing & Partial Payments:**
  - `ServiceResource` catalog (`consultation`, `follow_up`, `procedure`, `lab`, `other`).
  - Interactive `Repeater` in `InvoiceResource` with real-time (`live()`) subtotal, discount, and net total calculation.
  - Partial and split payments (`cash`, `card`, `instapay`, `wallet`, `bank_transfer`) via `PaymentsRelationManager` and table modal, automatic invoice status transitions (`unpaid` → `partially_paid` → `paid`), patient outstanding debt badges, and printable A5 Cairo RTL PDF invoices.
- **Expenses & Cash Shift Closing (Z-Report):**
  - `OpenCashShiftAction` prevents concurrent open shifts per employee.
  - `CloseCashShiftAction` computes `expected_cash = opening_balance + cash_payments - cash_expenses`, records `actual_cash` and `difference` (shortage/overage), supports accountant verification, provides a live `CashShiftStatusWidget` on the dashboard, and prints an A4 Cairo RTL Z-Report PDF.
- **Doctor Schedules, Exceptions & Capacity Limits:**
  - Weekly `DoctorScheduleResource` (`day_of_week`, working hours, `max_bookings`, `slot_duration_minutes`) and `DoctorExceptionResource` (`holiday` or `custom_hours`) operating primarily at the clinic (solo-doctor) level (`doctor_id = null`), with nullable `doctor_id` foreign keys prepared for future multi-doctor expansion.
  - `ValidateBookingAvailabilityAction` enforces holidays, off-days, and daily capacity across both online and reception booking, while allowing authorized emergency overrides (`is_emergency = true`).

### Phase 2 — Deep Clinical EMR & Doctor Speed
- **Critical Clinical Alerts & Vitals Tracking:**
  - `patients` clinical fields (`drug_allergies`, `chronic_diseases`, `clinical_alert_notes`, `is_pregnant_or_lactating`, `blood_type`) surfaced in a prominent red/amber **Clinical Alert Banner** at the top of `ConsultationForm` and `PatientInfolist` (visible only to `super_admin` and `doctor`).
  - `PatientVitals` model, `VitalsRelationManager`, and `PatientVitalsChartWidget` tracking systolic blood pressure, weight (kg), and blood sugar trends across visits.
- **Prescription & Diagnosis Macros (`PrescriptionTemplateResource`):**
  - Reusable templates with default diagnosis, clinical notes, general instructions, and ordered medication items.
  - Live `Select` macro picker inside `ConsultationForm` populates diagnosis and medications in one click (`ApplyPrescriptionTemplateAction`), plus a one-click **"حفظ الروشتة كقالب جاهز"** header button (`SavePrescriptionAsTemplateAction`) in `EditConsultation`.
- **Private Medical Attachments (Labs & Radiology):**
  - `MedicalAttachmentsRelationManager` attached to both `PatientResource` and `ConsultationResource` (hidden from receptionists & accountants).
  - Supports PDF, JPG, PNG, and WebP up to 10 MB stored privately on disk `local` (`storage/app/private/medical-attachments/{patient_id}/`), abnormality badges (`is_abnormal`), type/date filtering, and authorized inline preview/download routes.

### Phase 3 — Meta WhatsApp Cloud API Automation & Live Waiting Room TV
- **Fault-Tolerant WhatsApp Automation (`MetaWhatsAppService`):**
  - Automatic Egyptian E.164 phone normalization (`01012345678` → `201012345678`).
  - Queued jobs (`SendBookingConfirmationJob`, `SendWhatsAppTemplateJob`) with `retry(3, ...)` and full audit logging in `whatsapp_logs` (`pending`, `sent`, `failed`, `skipped`). When `WHATSAPP_ENABLED=false`, messages are cleanly logged as `skipped` without interrupting clinic workflows.
  - Four automated scenarios:
    1. **Instant Booking Confirmation** dispatched after transaction commit in `BookAppointmentAction`.
    2. **Scheduled Next-Day Reminders** via `php artisan appointments:send-reminders` (scheduled daily at `18:00` in `routes/console.php`, duplicate-safe).
    3. **Approaching Turn Alerts** (`NotifyUpcomingQueuePatientsAction`) automatically sent to the 2nd and 3rd waiting patients when the next patient is called.
    4. **Signed PDF Prescription Delivery** (`SendPrescriptionWhatsAppAction`) generating an A5 Cairo PDF and sending a 7-day signed download link via Meta template document header (triggered via the **"إرسال الروشتة واتساب"** button in `EditConsultation`, or programmatically via `CompleteConsultationAction` when `WHATSAPP_AUTO_SEND_PRESCRIPTION=true`).
  - Read-only `WhatsappLogResource` with failed-message retry (`RetryWhatsappLogAction`) and a **"اختبار اتصال واتساب"** test modal (`SendTestWhatsAppMessageAction`).
- **Live Waiting Room TV Display (`/waiting-room`):**
  - Dark-mode Arabic RTL TV screen polling `GET /waiting-room/state` every 5 seconds with a `Web Audio API` chime followed by an **Arabic spoken voice announcement** (`Web Speech API` `speechSynthesis`) calling the queue number and patient name with gender-aware polite phrasing, plus a manual replay button.
  - **Strict Privacy:** Exposes only `queue_number`, shortened display name (e.g., `أحمد ا.`), emergency priority flag, waiting count, and clinic status (`open` / `break`)—never phone numbers, diagnoses, fees, or notes.
  - Protected by `WAITING_ROOM_TOKEN` (`?token=...` or `X-Waiting-Room-Token` header) or an authenticated admin with `manage_waiting_room`.
  - Dashboard `WaitingRoomControlWidget` and quick actions in `AppointmentsTable` for **"استدعاء المريض التالي"** (`CallNextPatientAction` prioritizing `is_emergency = true`), **"تسجيل غياب"** (`MarkPatientNoShowAction`), clinic break toggle, and opening the TV display.

---

## Routes Overview

| Method | URI | Route Name | Access / Middleware | Purpose |
| :--- | :--- | :--- | :--- | :--- |
| `GET` | `/` | `home` | Public | Arabic RTL patient online booking portal |
| `POST` | `/appointments/book` | `appointments.book` | `throttle:10,1` | Create online booking (enforces schedule & capacity) |
| `GET` | `/appointments/confirmation/{appointment}` | `appointments.confirmation` | `signed` | Printable booking confirmation ticket |
| `GET` | `/appointments/track` | `appointments.track` | Public | Track appointments by phone or patient code |
| `POST` | `/appointments/{appointment}/cancel` | `appointments.cancel` | `signed` | Self-cancel booked appointment |
| `GET` | `/waiting-room` | `waiting-room.display` | Token or `manage_waiting_room` | Live clinic waiting room TV display |
| `GET` | `/waiting-room/state` | `waiting-room.state` | Token or `manage_waiting_room` | Privacy-safe JSON queue state (polled every 5s) |
| `GET` | `/prescriptions/{prescription}/print` | `prescriptions.print` | `auth:admin` + Policy | A5 Arabic Cairo PDF prescription |
| `GET` | `/prescriptions/{prescription}/download-signed` | `prescriptions.signed-download` | `signed` | Temporary signed PDF link for WhatsApp delivery |
| `GET` | `/invoices/{invoice}/print` | `invoices.print` | `auth:admin` + Policy | A5 Arabic Cairo PDF multi-service invoice |
| `GET` | `/cash-shifts/{cashShift}/print` | `cash-shifts.print` | `auth:admin` + Policy | A4 Arabic Cairo PDF Cash Shift Z-Report |
| `GET` | `/medical-attachments/{attachment}/view` | `medical-attachments.view` | `auth:admin` + Policy | Private inline preview of lab/radiology files |
| `GET` | `/medical-attachments/{attachment}/download` | `medical-attachments.download` | `auth:admin` + Policy | Private download of lab/radiology files |
| `GET` | `/admin` | Filament Panel | `auth:admin` | Clinic administration & EMR dashboard |

---

## Installation & Setup

### Prerequisites
- PHP `>= 8.4` (with `pdo_mysql`, `mbstring`, `gd`, `xml`, `bcmath`, `intl`)
- Composer `>= 2.x`
- Node.js `>= 20.x` & npm
- MySQL `>= 8.0`

### 1. Clone & Install Dependencies

```bash
git clone <your-repository-url> dr-code
cd dr-code
composer install
npm install
```

### 2. Configure Environment

```bash
cp .env.example .env
php artisan key:generate
```

Configure database and clinic settings in `.env`:

```env
APP_NAME="Dr.Code"
APP_LOCALE=ar
APP_FALLBACK_LOCALE=ar

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=dr-code
DB_USERNAME=your_username
DB_PASSWORD=your_password

QUEUE_CONNECTION=database
```

### 3. Custom Environment Variables

| Variable | Default | Description |
| :--- | :--- | :--- |
| `WHATSAPP_ENABLED` | `false` | Master toggle for Meta WhatsApp Cloud API (`false` logs `skipped` safely) |
| `WHATSAPP_API_VERSION` | `v21.0` | Meta Graph API version |
| `WHATSAPP_PHONE_NUMBER_ID` | *(empty)* | WhatsApp Business Phone Number ID from Meta Developer Portal |
| `WHATSAPP_ACCESS_TOKEN` | *(empty)* | Permanent System User access token for Meta Cloud API |
| `WHATSAPP_AUTO_SEND_PRESCRIPTION` | `false` | Automatically send PDF prescription via WhatsApp on consultation completion |
| `WHATSAPP_TEMPLATE_LANGUAGE` | `ar` | Default language code for approved Meta templates |
| `WHATSAPP_TEMPLATE_BOOKING_CONFIRMATION` | `booking_confirmation` | Meta template name for booking confirmations |
| `WHATSAPP_TEMPLATE_APPOINTMENT_REMINDER` | `appointment_reminder` | Meta template name for next-day appointment reminders |
| `WHATSAPP_TEMPLATE_QUEUE_TURN_ALERT` | `queue_turn_alert` | Meta template name for approaching turn alerts |
| `WHATSAPP_TEMPLATE_PRESCRIPTION_READY` | `prescription_ready` | Meta template name (with PDF document header) for prescriptions |
| `CLINIC_NAME` | `عيادة د. كود` | Clinic display name shown in WhatsApp messages and TV display |
| `CLINIC_LOCATION_URL` | *(empty)* | Google Maps URL included in booking & reminder messages |
| `WAITING_ROOM_TOKEN` | *(empty)* | Secret access token required for unauthenticated TV display access (`?token=...`) |
| `WAITING_ROOM_PRIVACY_MODE` | `short_name` | Patient name formatting on TV display (`short_name` or `queue_only`) |

### 4. Migrate, Seed & Build Assets

```bash
php artisan migrate --seed
npm run build
```

### 5. Run Application, Queue Worker & Scheduler

```bash
# Development server
php artisan serve

# Queue worker (processes WhatsApp confirmation, reminder, alert, and PDF jobs)
php artisan queue:work --tries=3

# Scheduler (runs `appointments:send-reminders` daily at 18:00 — add to cron in production)
php artisan schedule:run
# Or for local development:
php artisan schedule:work
```

---

## Demo Credentials

Seeded automatically by `DatabaseSeeder` (Admin Panel URL: `/admin`):

| Role | Name | Email | Password | Scope |
| :--- | :--- | :--- | :--- | :--- |
| **Clinic Director (`super_admin`)** | مدير العيادة | `admin@admin.com` | `123456789` | Full system access + read-only Audit Log |
| **Doctor (`doctor`)** | د. أحمد محمود | `doctor@admin.com` | `123456789` | EMR, clinical alerts, vitals, prescriptions, templates, labs, schedules, emergency override |
| **Receptionist (`receptionist`)** | موظف الاستقبال | `reception@admin.com` | `123456789` | Patients (basic), bookings, queue/TV, multi-service billing, cash shifts, expenses, WhatsApp logs (no EMR access) |
| **Accountant (`accountant`)** | المحاسب المالي | `accountant@admin.com` | `123456789` | Financial oversight, invoices, payments, expenses, cash shift verification & Z-Reports (no EMR/WhatsApp access) |

> **Security & Architecture Notes:**
> - Change all seeded passwords immediately before deploying to production.
> - **Deployment Scope:** Dr.Code is architected as a **Single-Clinic / Solo-Doctor Standalone** application (one database per clinic), with in-panel staff management (`AdminResource`), centralized clinic settings & fees (`ManageClinicSettings`), payment refunds (`RefundPaymentAction`), follow-up scheduling (`ScheduleFollowUpAppointmentAction`), and periodic P&L reporting (`FinancialReportPage`).

---

## Quality & Testing

The codebase is verified by **40 automated Pest tests (361 assertions)** covering every workflow, privacy boundary, financial formula, and API failure path:

```bash
# Run the complete test suite
php artisan test --compact

# Format PHP files with Laravel Pint
vendor/bin/pint --dirty
```

### Test Suite Coverage (`tests/Feature/`)
- `OnlineBookingTest.php`: Public booking, phone matching, duplicate prevention, signed ticket & self-cancellation, admin notifications.
- `RolesAndAuditTest.php`: Strict RBAC boundaries across all 4 roles, EMR isolation for receptionists/accountants, dirty attribute Audit Log verification, and full Filament page rendering.
- `MultiServiceBillingTest.php`: Multi-service invoices with discounts, partial/full payments, overpayment rejection, patient debt balances, and Cairo PDF invoice generation.
- `CashShiftClosingTest.php`: Concurrent shift prevention, cash vs. electronic payment separation, cash vs. transfer expense handling, expected cash formula, shortage/overage calculation, and Z-Report PDF generation.
- `DoctorScheduleCapacityTest.php`: Weekly off-days, holiday exceptions, `custom_hours` overrides, `max_bookings` enforcement, cancellation capacity release, and permission-gated emergency overrides.
- `ClinicalAlertsAndVitalsTest.php`: Clinical alerts persistence & audit logging, vitals recording, alert banner visibility for doctors, and strict hiding from receptionists/accountants.
- `PrescriptionMacrosTest.php`: Template creation, one-click application (`ApplyPrescriptionTemplateAction`), saving live prescriptions as templates (`SavePrescriptionAsTemplateAction`), and role enforcement.
- `MedicalAttachmentsPrivacyTest.php`: Private `local` disk storage, MIME/size validation, authorized preview/download for doctors & admins, `403 Forbidden` enforcement for receptionists/accountants, and audit logging.
- `WhatsAppIntegrationTest.php`: Egyptian E.164 phone formatting, `Http::fake()` Meta Cloud API confirmations, `appointments:send-reminders` deduplication, signed PDF prescription delivery, API failure logging & retry, `WHATSAPP_ENABLED=false` graceful skip, and `WhatsappLogPolicy`.
- `WaitingRoomQueueTest.php`: Emergency priority queue calling, upcoming patient alerts, non-disruptive no-show marking, `WAITING_ROOM_TOKEN` protection, and strict JSON/HTML privacy verification.

---

## License

This project is open-sourced software licensed under the [MIT License](https://opensource.org/licenses/MIT).
