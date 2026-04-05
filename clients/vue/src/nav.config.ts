export interface NavItem {
  label: string
  icon: string
  to: string
  requiresAuth?: boolean
  requiresSubscription?: boolean
  requiresPaidMode?: boolean
}

export const navItems: NavItem[] = [
  {
    label: 'Dashboard',
    icon: 'LayoutDashboard',
    to: '/dashboard',
    requiresAuth: true,
  },
  {
    label: 'Upgrade',
    icon: 'Sparkles',
    to: '/upgrade',
    requiresAuth: true,
    requiresPaidMode: true,
  },
  {
    label: 'Settings',
    icon: 'Settings',
    to: '/settings',
    requiresAuth: true,
  },
]
