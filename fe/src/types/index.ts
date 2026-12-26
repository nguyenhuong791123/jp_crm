export interface User {
  id: number;
  name: string;
  email: string;
  role: string;
  campus: string | null;
  is_active: boolean;
  created_at: string;
  updated_at: string;
}
