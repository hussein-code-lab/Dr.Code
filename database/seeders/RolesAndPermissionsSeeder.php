<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    public const string GUARD_NAME = 'admin';

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = [
            // Patients
            'view_any_patient',
            'view_patient',
            'create_patient',
            'update_patient',
            'delete_patient',

            // Appointments
            'view_any_appointment',
            'view_appointment',
            'create_appointment',
            'update_appointment',
            'delete_appointment',
            'override_booking_capacity',

            // Consultations (EMR)
            'view_any_consultation',
            'view_consultation',
            'create_consultation',
            'update_consultation',
            'delete_consultation',

            // Prescriptions
            'view_any_prescription',
            'view_prescription',
            'create_prescription',
            'update_prescription',
            'delete_prescription',
            'print_prescription',

            // Medicines
            'view_any_medicine',
            'view_medicine',
            'create_medicine',
            'update_medicine',
            'delete_medicine',

            // Patient Vitals & Clinical Alerts
            'view_any_patient_vitals',
            'view_patient_vitals',
            'create_patient_vitals',
            'update_patient_vitals',
            'delete_patient_vitals',

            // Prescription Templates (Macros)
            'view_any_prescription_template',
            'view_prescription_template',
            'create_prescription_template',
            'update_prescription_template',
            'delete_prescription_template',

            // Medical Attachments (Labs & Radiology)
            'view_any_medical_attachment',
            'view_medical_attachment',
            'create_medical_attachment',
            'update_medical_attachment',
            'delete_medical_attachment',

            // Services
            'view_any_service',
            'view_service',
            'create_service',
            'update_service',
            'delete_service',

            // Invoices
            'view_any_invoice',
            'view_invoice',
            'create_invoice',
            'update_invoice',
            'delete_invoice',
            'print_invoice',

            // Payments
            'view_any_payment',
            'view_payment',
            'create_payment',
            'update_payment',
            'delete_payment',
            'refund_payment',

            // Cash Shifts
            'view_any_cash_shift',
            'view_cash_shift',
            'create_cash_shift',
            'update_cash_shift',
            'delete_cash_shift',
            'close_cash_shift',
            'verify_cash_shift',
            'print_cash_shift',

            // Expenses
            'view_any_expense',
            'view_expense',
            'create_expense',
            'update_expense',
            'delete_expense',

            // Doctor Schedules & Exceptions
            'view_any_doctor_schedule',
            'view_doctor_schedule',
            'create_doctor_schedule',
            'update_doctor_schedule',
            'delete_doctor_schedule',
            'view_any_doctor_exception',
            'view_doctor_exception',
            'create_doctor_exception',
            'update_doctor_exception',
            'delete_doctor_exception',

            // Activity Log
            'view_any_activity_log',
            'view_activity_log',

            // WhatsApp & Waiting Room
            'view_any_whatsapp_log',
            'view_whatsapp_log',
            'retry_whatsapp_log',
            'send_whatsapp_message',
            'manage_waiting_room',

            // Widgets / Stats
            'view_financial_stats',
            'view_medical_stats',
        ];

        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission, self::GUARD_NAME);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $superAdmin = Role::findOrCreate('super_admin', self::GUARD_NAME);
        $superAdmin->syncPermissions($permissions);

        $doctor = Role::findOrCreate('doctor', self::GUARD_NAME);
        $doctor->syncPermissions([
            'view_any_patient',
            'view_patient',
            'update_patient',
            'view_any_appointment',
            'view_appointment',
            'update_appointment',
            'override_booking_capacity',
            'view_any_consultation',
            'view_consultation',
            'create_consultation',
            'update_consultation',
            'view_any_prescription',
            'view_prescription',
            'create_prescription',
            'update_prescription',
            'print_prescription',
            'view_any_medicine',
            'view_medicine',
            'create_medicine',
            'update_medicine',
            'view_any_patient_vitals',
            'view_patient_vitals',
            'create_patient_vitals',
            'update_patient_vitals',
            'delete_patient_vitals',
            'view_any_prescription_template',
            'view_prescription_template',
            'create_prescription_template',
            'update_prescription_template',
            'delete_prescription_template',
            'view_any_medical_attachment',
            'view_medical_attachment',
            'create_medical_attachment',
            'update_medical_attachment',
            'delete_medical_attachment',
            'view_any_doctor_schedule',
            'view_doctor_schedule',
            'create_doctor_schedule',
            'update_doctor_schedule',
            'view_any_doctor_exception',
            'view_doctor_exception',
            'create_doctor_exception',
            'update_doctor_exception',
            'view_any_whatsapp_log',
            'view_whatsapp_log',
            'send_whatsapp_message',
            'manage_waiting_room',
            'view_medical_stats',
        ]);

        $receptionist = Role::findOrCreate('receptionist', self::GUARD_NAME);
        $receptionist->syncPermissions([
            'view_any_patient',
            'view_patient',
            'create_patient',
            'update_patient',
            'view_any_appointment',
            'view_appointment',
            'create_appointment',
            'update_appointment',
            'view_any_service',
            'view_service',
            'view_any_invoice',
            'view_invoice',
            'create_invoice',
            'update_invoice',
            'print_invoice',
            'view_any_payment',
            'view_payment',
            'create_payment',
            'view_any_cash_shift',
            'view_cash_shift',
            'create_cash_shift',
            'close_cash_shift',
            'print_cash_shift',
            'view_any_expense',
            'view_expense',
            'create_expense',
            'view_any_doctor_schedule',
            'view_doctor_schedule',
            'view_any_doctor_exception',
            'view_doctor_exception',
            'view_any_whatsapp_log',
            'view_whatsapp_log',
            'retry_whatsapp_log',
            'send_whatsapp_message',
            'manage_waiting_room',
        ]);

        $accountant = Role::findOrCreate('accountant', self::GUARD_NAME);
        $accountant->syncPermissions([
            'view_any_patient',
            'view_patient',
            'view_any_service',
            'view_service',
            'create_service',
            'update_service',
            'view_any_invoice',
            'view_invoice',
            'print_invoice',
            'view_any_payment',
            'view_payment',
            'refund_payment',
            'view_any_cash_shift',
            'view_cash_shift',
            'verify_cash_shift',
            'print_cash_shift',
            'view_any_expense',
            'view_expense',
            'create_expense',
            'update_expense',
            'view_financial_stats',
        ]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
