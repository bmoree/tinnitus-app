export interface User {
  id: number
  name: string
  email: string
  pending_email: string | null
  has_pending_email: boolean
  email_verified_at: string | null
  created_at: string
  updated_at: string
}

export interface LoginCredentials {
  email: string
  password: string
}

export interface RegisterData {
  name: string
  email: string
  password: string
  password_confirmation: string
  tos_accepted: boolean
  tos_version: string
}

export interface ForgotPasswordData {
  email: string
}

export interface ResetPasswordData {
  token: string
  email: string
  password: string
  password_confirmation: string
}

export interface UpdateProfileData {
  name: string
  email: string
}

export interface ChangePasswordData {
  current_password: string
  password: string
  password_confirmation: string
}

export interface DeleteAccountData {
  password: string
}
