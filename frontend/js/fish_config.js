/**
 * ========================================================
 * FISH CATCHER - DEVELOPER FISH & GAMEPLAY CONFIGURATION
 * File: frontend/js/fish_config.js
 * ========================================================
 * 
 * Theme A (Low Coupling & High Cohesion):
 * Central data configuration module completely decoupled from simulation physics and rendering.
 * Developers can add new fish species, tune mark values, adjust difficulty timers,
 * or tweak ocean zone palettes here without touching core engine code.
 */

const FISH_SPECIES = [
    {
        id: 'clownfish',
        name: 'Striped Clownfish',
        points: 40,               // DEVELOPER: Marks awarded on catch
        rarity: 'Common',
        isSpecial: false,         // Set true to activate Marc Conrad API puzzle
        speedBase: 1.15,          // Swimming speed
        sizeX: 14,                // Width (hitbox & visual scale)
        sizeY: 7,                 // Height
        color: '#fb923c',         // Primary body color
        accentColor: '#ea580c',   // Fin / trim color
        bellyColor: '#ffffff',    // Belly highlight
        stripeColor: '#ffffff',   // Optional reef stripes
        glow: null,               // Optional bioluminescent aura
        minDepth: 95,             // Shallow reef layer
        maxDepth: 195,
    },
    {
        id: 'tang',
        name: 'Azure Tang',
        points: 75,
        rarity: 'Common',
        isSpecial: false,
        speedBase: 1.45,
        sizeX: 16,
        sizeY: 8.5,
        color: '#38bdf8',
        accentColor: '#0284c7',
        bellyColor: '#bae6fd',
        stripeColor: '#0f172a',
        glow: null,
        minDepth: 115,
        maxDepth: 255,
    },
    {
        id: 'barb',
        name: 'Gilded Barb',
        points: 110,
        rarity: 'Uncommon',
        isSpecial: false,
        speedBase: 1.85,
        sizeX: 18,
        sizeY: 9,
        color: '#fbbf24',
        accentColor: '#d97706',
        bellyColor: '#fef3c7',
        stripeColor: null,
        glow: 'rgba(251, 191, 36, 0.42)',
        minDepth: 140,
        maxDepth: 315,
    },
    {
        id: 'redfin',
        name: 'Crimson Redfin',
        points: 160,
        rarity: 'Uncommon',
        isSpecial: false,
        speedBase: 2.15,
        sizeX: 20,
        sizeY: 10,
        color: '#f43f5e',
        accentColor: '#be123c',
        bellyColor: '#ffe4e6',
        stripeColor: null,
        glow: 'rgba(244, 63, 94, 0.45)',
        minDepth: 175,
        maxDepth: 355,
    },
    {
        id: 'angelfish',
        name: 'Phantom Angelfish',
        points: 220,
        rarity: 'Rare',
        isSpecial: false,
        speedBase: 2.55,
        sizeX: 22,
        sizeY: 14,
        color: '#c084fc',
        accentColor: '#7e22ce',
        bellyColor: '#f3e8ff',
        stripeColor: '#e9d5ff',
        glow: 'rgba(192, 132, 252, 0.65)',
        minDepth: 215,
        maxDepth: 395,
    },
    {
        id: 'biolume',
        name: 'Abyssal Biolume',
        points: 300,
        rarity: 'Mythic',
        isSpecial: false,
        speedBase: 2.85,
        sizeX: 25,
        sizeY: 11.5,
        color: '#2dd4bf',
        accentColor: '#0f766e',
        bellyColor: '#ccfbf1',
        stripeColor: '#5eead4',
        glow: 'rgba(45, 212, 191, 0.85)',
        minDepth: 260,
        maxDepth: 420,
    },
    {
        // SPECIAL FISH: DR. MARC CONRAD'S API RIDDLE CHALLENGER
        id: 'oracle',
        name: 'Golden Oracle of Conrad',
        points: 150,              // Base catch marks (+200 marks rewarded via API riddle!)
        rarity: 'Legendary',
        isSpecial: true,          // Automatically summons Dr. Marc Conrad's Fish API challenge
        speedBase: 2.15,
        sizeX: 20,
        sizeY: 10,
        color: '#fbbf24',
        accentColor: '#f59e0b',
        bellyColor: '#fffbeb',
        stripeColor: '#fef08a',
        glow: 'rgba(251, 191, 36, 0.95)',
        minDepth: 155,
        maxDepth: 385,
    },
];

const DIFFICULTY_CONFIG = {
    Easy: {
        duration: 90,
        speedMultiplier: 0.65,
        scoreMultiplier: 0.5,
        jellyfishCount: 0,
        zapPenalty: 0,
        dropSpeed: 7.4,
        retractSpeed: 9.2,
        fishCount: 9,
    },
    Normal: {
        duration: 60,
        speedMultiplier: 1.0,
        scoreMultiplier: 1.0,
        jellyfishCount: 1,
        zapPenalty: 120,
        dropSpeed: 8.6,
        retractSpeed: 10.4,
        fishCount: 11,
    },
    Hard: {
        duration: 30,
        speedMultiplier: 1.45,
        scoreMultiplier: 2.0,
        jellyfishCount: 2,
        zapPenalty: 280,
        dropSpeed: 9.8,
        retractSpeed: 11.6,
        fishCount: 13,
    },
};

const LEVEL_TARGET_MARKS = {
    Easy:   [350, 500, 650, 850, 1050, 1250],
    Normal: [800, 1100, 1400, 1700, 2000, 2300],
    Hard:   [1400, 1800, 2150, 2500, 2850, 3200],
};

const OCEAN_ZONE_THEMES = {
    reef: {
        skyTop: '#04142c',
        skyBottom: '#164e78',
        waterTop: '#0369a1',
        waterMid: '#074674',
        waterDeep: '#021024',
        rayColor: 'rgba(125, 211, 252, 0.14)',
        moonColor: '#e0f2fe',
    },
    bay: {
        skyTop: '#041f2a',
        skyBottom: '#0f5c63',
        waterTop: '#0d9488',
        waterMid: '#0f5557',
        waterDeep: '#02171a',
        rayColor: 'rgba(94, 234, 212, 0.14)',
        moonColor: '#ccfbf1',
    },
    fjord: {
        skyTop: '#091128',
        skyBottom: '#1e3a5f',
        waterTop: '#1d4ed8',
        waterMid: '#1e3a8a',
        waterDeep: '#02091c',
        rayColor: 'rgba(165, 180, 252, 0.15)',
        moonColor: '#e0e7ff',
        aurora: true,
    },
    trench: {
        skyTop: '#090617',
        skyBottom: '#1e1b4b',
        waterTop: '#312e81',
        waterMid: '#17153b',
        waterDeep: '#02020f',
        rayColor: 'rgba(192, 132, 252, 0.13)',
        moonColor: '#fae8ff',
    },
};

if (typeof window !== 'undefined') {
    window.FISH_SPECIES = FISH_SPECIES;
    window.DIFFICULTY_CONFIG = DIFFICULTY_CONFIG;
    window.LEVEL_TARGET_MARKS = LEVEL_TARGET_MARKS;
    window.OCEAN_ZONE_THEMES = OCEAN_ZONE_THEMES;
}
