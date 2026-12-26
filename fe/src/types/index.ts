export interface User {
  id: number;
  name: string;
  email: string;
  role: string;
  is_active: boolean;
  created_at: string;
  updated_at: string;
}

export interface Customer {
  id: number;
  company_name: string;
  contact_name: string | null;
  email: string | null;
  phone: string | null;
  industry: string | null;
  address: string | null;
  status: string;
  notes: string | null;
  created_by: number | null;
  created_at: string;
  updated_at: string;
}

export interface Deal {
  id: number;
  title: string;
  customer_id: number;
  assigned_to: number | null;
  stage: string;
  amount: number | null;
  expected_close_date: string | null;
  probability: number | null;
  description: string | null;
  customer: Customer | null;
  assignee: User | null;
  created_at: string;
  updated_at: string;
}

export interface Activity {
  id: number;
  deal_id: number | null;
  customer_id: number | null;
  user_id: number;
  type: string;
  subject: string;
  body: string | null;
  scheduled_at: string | null;
  completed_at: string | null;
  created_at: string;
}

export interface EmailLog {
  id: number;
  customer_id: number | null;
  deal_id: number | null;
  sent_by: number;
  to_address: string;
  subject: string;
  body: string | null;
  sent_at: string;
}
