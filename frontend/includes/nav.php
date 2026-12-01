<?php
/**
 * Shared Vertical Sidebar Navigation Include
 * File: frontend/includes/nav.php
 * 
 * Demonstrates:
 * - Clean Vertical Menu Stack (Hunter's Hub -> Leaderboard -> Gear -> Profile)
 * - Low Coupling (Theme A): Single reusable sidebar shared across all hub screens.
 */

$activeNav = $activeNav ?? 'dashboard';
?>
<aside class="sidebar-rail" aria-label="Primary Navigation">
    <div class="sidebar-brand">
        <svg viewBox="0 0 64 64" fill="none" class="sidebar-logo-svg" aria-hidden="true">
            <defs>
                <linearGradient id="sideRing" x1="8" y1="8" x2="56" y2="56" gradientUnits="userSpaceOnUse">
                    <stop offset="0%" stop-color="#67e8f9" />
                    <stop offset="100%" stop-color="#2dd4bf" />
                </linearGradient>
                <linearGradient id="sideFish" x1="16" y1="24" x2="48" y2="44" gradientUnits="userSpaceOnUse">
                    <stop offset="0%" stop-color="#38bdf8" />
                    <stop offset="100%" stop-color="#5eead4" />
                </linearGradient>
            </defs>
            <rect x="4" y="4" width="56" height="56" rx="16" fill="rgba(4, 20, 42, 0.85)" stroke="url(#sideRing)" stroke-width="2" />
            <path d="M15 37c5.5-9.5 17.5-12 27.5-6l9-6.5-3 12.5 3 12.5-9-6.5c-10 6-22 3.5-27.5-6Z" fill="url(#sideFish)" />
            <circle cx="23.5" cy="35.5" r="2.3" fill="#031526" />
        </svg>
        <div>
            <div class="sidebar-brand-title">Fish Catcher</div>
            <div class="sidebar-brand-sub">Deep Sea Arcade</div>
        </div>
    </div>

    <nav class="sidebar-menu-stack">
        <a href="dashboard.php" class="sidebar-nav-btn <?= $activeNav === 'dashboard' ? 'active' : '' ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="icon-md">
                <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z" />
                <polyline points="9 22 9 12 15 12 15 22" />
            </svg>
            <span>Hunter's Hub</span>
        </a>

        <a href="leaderboard.php" class="sidebar-nav-btn <?= $activeNav === 'leaderboard' ? 'active' : '' ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="icon-md">
                <path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6" />
                <path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18" />
                <path d="M4 22h16" />
                <path d="M18 2H6v7a6 6 0 0 0 12 0V2Z" />
            </svg>
            <span>Leaderboard</span>
        </a>

        <a href="gear.php" class="sidebar-nav-btn <?= $activeNav === 'gear' ? 'active' : '' ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="icon-md">
                <line x1="4" x2="20" y1="6" y2="6" />
                <line x1="4" x2="20" y1="12" y2="12" />
                <line x1="4" x2="20" y1="18" y2="18" />
                <circle cx="9" cy="6" r="2" fill="currentColor" />
                <circle cx="15" cy="12" r="2" fill="currentColor" />
                <circle cx="10" cy="18" r="2" fill="currentColor" />
            </svg>
            <span>Gear</span>
        </a>

        <a href="profile.php" class="sidebar-nav-btn <?= $activeNav === 'profile' ? 'active' : '' ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="icon-md">
                <path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2" />
                <circle cx="12" cy="7" r="4" />
            </svg>
            <span>Profile</span>
        </a>
    </nav>

    <div class="sidebar-footer">
        <a href="logout.php" id="logoutBtn" class="btn-ocean-secondary sidebar-signout-btn">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" class="icon-sm">
                <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" />
                <polyline points="16 17 21 12 16 7" />
                <line x1="21" y1="12" x2="9" y2="12" />
            </svg>
            <span>Sign Out</span>
        </a>
    </div>
</aside>
