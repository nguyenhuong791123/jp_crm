export interface User {
  id: number;
  name: string;
  email: string;
  role: string;
  campus: string | null;
  is_active?: boolean;
  created_at?: string;
  updated_at?: string;
}

export interface PaginatedResponse<T> {
  status: string;
  data: T[];
  meta: {
    total: number;
    per_page: number;
    current_page: number;
    last_page: number;
  };
}

export interface ApiResponse<T> {
  status: string;
  data: T;
  message?: string;
  state_version?: number;
  evidence?: Record<string, unknown>;
}

export interface Student {
  id: number;
  student_id: string;
  last_name: string;
  first_name: string;
  last_name_kana: string;
  first_name_kana: string;
  gender: string;
  birth_date: string;
  grade: string;
  status: string;
  brand: string | null;
  campus: string | null;
  trial_date: string | null;
  enrolled_date: string | null;
  guardian1_name: string | null;
  guardian1_phone: string | null;
  guardian1_email: string | null;
  course: string | null;
  english_level: string | null;
  monthly_fee: number | null;
  staff: string | null;
  state_version: number;
  created_at: string;
}

export interface Enrollment {
  id: number;
  contract_no: string;
  brand: string;
  campus: string;
  course: string;
  student_last_name: string;
  student_first_name: string;
  grade: string;
  guardian_last_name: string;
  guardian_first_name: string;
  guardian_email: string;
  trial_date: string | nullFILE: fe/src/types/index.ts
```typescript
export interface User {
  id: number;
  name: string;
  email: string;
  role: string;
  campus: string | null;
  is_active?: boolean;
  created_at?: string;
}

export interface PaginatedMeta {
  total: number;
  per_page: number;
  current_page: number;
  last_page: number;
}

export interface Student {
  id: number;
  student_id: string;
  last_name: string;
  first_name: string;
  last_name_kana: string;
  first_name_kana: string;
  gender: string;
  birth_date: string;
  grade: string;
  status: string;
  brand: string | null;
  campus: string | null;
  trial_date: string | null;
  enrolled_date: string | null;
  guardian1_name: string | null;
  guardian1_phone: string | null;
  guardian1_email: string | null;
  course: string | null;
  english_level: string | null;
  monthly_fee: number | null;
  staff: string | null;
  state_version: number;
  created_at: string;
}

export interface Enrollment {
  id: number;
  contract_no: string;
  brand: string;
  campus: string;
  course: string;
  student_last_name: string;
  student_first_name: string;
  student_last_name_kana: string;
  student_first_name_kana: string;
  grade: string;
  guardian_last_name: string;
  guardian_first_name: string;
  guardian_email: string;
  guardian_mobile: string;
  trial_date: string | null;
  contract_date: string;
  monthly_fee: number;
  enrollment_fee_final: number;
  special_condition: string | null;
  staff: string;
  status: string;
  campus_approver: string | null;
  campus_approved_at: string | null;
  state_version: number;
  created_at: string;
}

export interface Inquiry {
  id: number;
  inquiry_id: string;
  inquiry_datetime: string | null;
  campus: string | null;
  brand: string | null;
  inquiry_type: string | null;
  channel: string | null;
  priority: string;
  status: string;
  student_name: string | null;
  guardian_name: string | null;
  guardian_phone: string | null;
  guardian_email: string | null;
  inquiry_content: string | null;
  assignee: string | null;
  next_action_date: string | null;
  state_version: number;
  created_at: string;
}

export interface Attendance {
  id: number;
  student_id: string;
  student_name: string | null;
  lesson_date: string;
  program: string | null;
  lesson_name: string | null;
  school: string | null;
  instructor: string | null;
  status: string;
  lesson_start_time: string | null;
  lesson_end_time: string | null;
  lesson_format: string | null;
  absence_reason: string | null;
  alert_flag: boolean;
  alert_message: string | null;
  state_version: number;
  created_at: string;
}

export interface Billing {
  id: number;
  invoice_no: string;
  billing_month: string;
  issued_date: string;
  due_date: string;
  school: string;
  student_code: string | null;
  guardian_name: string | null;
  guardian_email: string | null;
  tuition_fee: number;
  total_amount: number;
  paid_amount: number;
  unpaid_amount: number;
  payment_method: string;
  status: string;
  state_version: number;
  created_at: string;
}

export interface Instructor {
  id: number;
  instructor_code: string;
  name_kanji: string;
  name_kana: string;
  gender: string;
  employment_type: string;
  primary_school: string | null;
  subjects: string[] | null;
  status: string;
  hourly_rate: number;
  active_classes: number;
  monthly_lessons: number;
  avg_rating: number;
  email: string;
  mobile_phone: string;
  state_version: number;
  created_at: string;
}

export interface Classroom {
  id: number;
  school_code: string;
  school_name: string;
  school_name_kana: string;
  status: string;
  program_types: string[] | null;
  prefecture: string;
  city: string;
  phone: string;
  email: string;
  room_count: number;
  total_capacity: number;
  current_enrollment: number;
  manager_id: string | null;
  state_version: number;
}

export interface KpiItem {
  key: string;
  label: string;
  value: number;
  unit: string;
  trend: number;
  tone: string;
  target: number;
  achievement: number;
  link: string;
}

export interface DashboardData {
  kpis: KpiItem[];
  charts: {
    student_trend: { month: string; value: number; target: number }[];
    funnel: { label: string; value: number }[];
    course_donut: { label: string; value: number }[];
    enroll_trend: { month: string; enrolled: number; withdrawn: number }[];
  };
  alerts: { tone: string; title: string; body: string; link: string }[];
  tasks: { title: string; due: string; status: string }[];
}
```
