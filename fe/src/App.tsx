import React from "react";
import { BrowserRouter, Routes, Route, Navigate } from "react-router-dom";
import { AuthProvider, useAuth } from "./contexts/AuthContext";
import Layout from "./components/Layout";
import LoginPage from "./pages/LoginPage";
import DashboardPage from "./pages/DashboardPage";
import StudentsPage from "./pages/StudentsPage";
import EnrollmentsPage from "./pages/EnrollmentsPage";
import InquiriesPage from "./pages/InquiriesPage";
import AttendancesPage from "./pages/AttendancesPage";
import BillingsPage from "./pages/BillingsPage";
import InstructorsPage from "./pages/InstructorsPage";
import ClassroomsPage from "./pages/ClassroomsPage";
import UsersPage from "./pages/UsersPage";
import AuditLogsPage from "./pages/AuditLogsPage";
import MaintenancePage from "./pages/MaintenancePage";

function PrivateRoute({ children }: { children: React.ReactNode }) {
  const { user } = useAuth();
  return user ? <>{children}</> : <Navigate to="/login" replace />;
}

export default function App() {
  return (
    <AuthProvider>
      <BrowserRouter>
        <Routes>
          <Route path="/login" element={<LoginPage />} />
          <Route
            path="/"
            element={
              <PrivateRoute>
                <Layout />
              </PrivateRoute>
            }
          >
            <Route index element={<DashboardPage />} />
            <Route path="students" element={<StudentsPage />} />
            <Route path="enrollments" element={<EnrollmentsPage />} />
            <Route path="inquiries" element={<InquiriesPage />} />
            <Route path="attendances" element={<AttendancesPage />} />
            <Route path="billings" element={<BillingsPage />} />
            <Route path="instructors" element={<InstructorsPage />} />
            <Route path="classrooms" element={<ClassroomsPage />} />
            <Route path="users" element={<UsersPage />} />
            <Route path="audit-logs" element={<AuditLogsPage />} />
            <Route path="maintenance" element={<MaintenancePage />} />
          </Route>
          <Route path="*" element={<Navigate to="/" replace />} />
        </Routes>
      </BrowserRouter>
    </AuthProvider>
  );
}
