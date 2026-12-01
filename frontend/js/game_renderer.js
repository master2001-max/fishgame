/**
 * HTML5 Canvas 2D Ocean & Entity Rendering Module
 * File: frontend/js/game_renderer.js
 * 
 * Demonstrates:
 * - Theme A (Low Coupling & High Cohesion): All visual Canvas 2D drawing isolated from
 *   physics math and network API calls.
 * - Dynamic Environmental Interoperability: Reflects live Open-Meteo sea state (wave amplitude,
 *   arctic aurora, tropical water hue, storm rain particles).
 */

const OceanRenderer = {
    drawScene(ctx, state) {
        const {
            logicalW,
            logicalH,
            waterSurfaceY,
            sim,
            zoneTheme,
            marineGameplay,
            activeLure,
            missionStatus,
            getWaveHeight
        } = state;

        ctx.save();
        if (sim.shakeTime > 0) {
            const mag = sim.shakeTime * 18;
            ctx.translate((Math.random() - 0.5) * mag, (Math.random() - 0.5) * mag);
        }

        // 1. Sky Band (Twilight / Arctic / Storm)
        const skyGrad = ctx.createLinearGradient(0, 0, 0, waterSurfaceY + 10);
        skyGrad.addColorStop(0, zoneTheme.skyTop);
        skyGrad.addColorStop(0.65, zoneTheme.skyBottom);
        skyGrad.addColorStop(1, zoneTheme.waterTop);
        ctx.fillStyle = skyGrad;
        ctx.fillRect(0, 0, logicalW, waterSurfaceY + 10);

        // Optional Northern Aurora Ribbon for Arctic Fjord zone
        if (zoneTheme.aurora) {
            const auroraGrad = ctx.createLinearGradient(120, 10, 680, 65);
            auroraGrad.addColorStop(0, 'rgba(45, 212, 191, 0)');
            auroraGrad.addColorStop(0.35, 'rgba(45, 212, 191, 0.22)');
            auroraGrad.addColorStop(0.65, 'rgba(167, 139, 250, 0.2)');
            auroraGrad.addColorStop(1, 'rgba(56, 189, 248, 0)');
            ctx.fillStyle = auroraGrad;
            ctx.beginPath();
            ctx.moveTo(80, 38);
            ctx.quadraticCurveTo(320, 8 + Math.sin(sim.time) * 10, 560, 30);
            ctx.quadraticCurveTo(700, 46, 820, 22);
            ctx.lineTo(820, 62);
            ctx.lineTo(80, 62);
            ctx.closePath();
            ctx.fill();
        }

        // Moon & Twinkling Stars
        const moonGrad = ctx.createRadialGradient(130, 32, 3, 130, 32, 52);
        moonGrad.addColorStop(0, 'rgba(224, 242, 254, 0.92)');
        moonGrad.addColorStop(0.3, 'rgba(103, 232, 249, 0.3)');
        moonGrad.addColorStop(1, 'rgba(14, 165, 233, 0)');
        ctx.fillStyle = moonGrad;
        ctx.beginPath();
        ctx.arc(130, 32, 52, 0, Math.PI * 2);
        ctx.fill();

        ctx.fillStyle = zoneTheme.moonColor || '#e0f2fe';
        ctx.beginPath();
        ctx.arc(130, 32, 11.5, 0, Math.PI * 2);
        ctx.fill();

        [[240, 18], [320, 42], [415, 22], [520, 15], [610, 36], [690, 24], [795, 19]].forEach(([sx, sy], i) => {
            const twinkle = 0.3 + Math.abs(Math.sin(sim.time * 1.8 + i)) * 0.6;
            ctx.fillStyle = `rgba(224, 242, 254, ${twinkle.toFixed(2)})`;
            ctx.beginPath();
            ctx.arc(sx, sy, 1.2, 0, Math.PI * 2);
            ctx.fill();
        });

        // 2. Deep Ocean Water Gradient (Zone-responsive)
        const waterGrad = ctx.createLinearGradient(0, waterSurfaceY, 0, logicalH);
        waterGrad.addColorStop(0, zoneTheme.waterTop);
        waterGrad.addColorStop(0.24, zoneTheme.waterMid);
        waterGrad.addColorStop(0.65, '#042648');
        waterGrad.addColorStop(1, zoneTheme.waterDeep);
        ctx.fillStyle = waterGrad;
        ctx.fillRect(0, waterSurfaceY, logicalW, logicalH - waterSurfaceY);

        // 3. Volumetric Surface Light Rays
        ctx.save();
        [145, 425, 695].forEach((rx, idx) => {
            const sway = Math.sin(sim.time * 0.65 + idx * 1.5) * 26;
            const rayGrad = ctx.createLinearGradient(rx, waterSurfaceY, rx - 40, logicalH);
            rayGrad.addColorStop(0, zoneTheme.rayColor);
            rayGrad.addColorStop(0.65, 'rgba(56, 189, 248, 0.04)');
            rayGrad.addColorStop(1, 'rgba(14, 165, 233, 0)');
            ctx.fillStyle = rayGrad;
            ctx.beginPath();
            ctx.moveTo(rx - 32, waterSurfaceY);
            ctx.lineTo(rx + 46, waterSurfaceY);
            ctx.lineTo(rx + 135 + sway, logicalH);
            ctx.lineTo(rx - 95 + sway, logicalH);
            ctx.closePath();
            ctx.fill();
        });
        ctx.restore();

        // 4. Depth Sonar Scale Ticks (Left Edge UI inside canvas)
        ctx.save();
        ctx.fillStyle = 'rgba(148, 210, 255, 0.35)';
        ctx.font = '700 9px "JetBrains Mono", monospace';
        [[160, '50m'], [265, '100m'], [370, '150m']].forEach(([dy, label]) => {
            ctx.fillRect(8, dy, 8, 1);
            ctx.fillText(label, 20, dy + 3);
        });
        ctx.restore();

        // 5. Distant Reef Silhouettes, Coral Tufts & Kelp
        ctx.fillStyle = 'rgba(2, 18, 38, 0.72)';
        ctx.beginPath();
        ctx.moveTo(0, logicalH);
        ctx.lineTo(0, 405);
        ctx.quadraticCurveTo(130, 382, 260, 412);
        ctx.quadraticCurveTo(420, 430, 560, 392);
        ctx.quadraticCurveTo(720, 370, logicalW, 405);
        ctx.lineTo(logicalW, logicalH);
        ctx.closePath();
        ctx.fill();

        sim.kelp.forEach((k) => {
            const sway = Math.sin(sim.time * 1.8 + k.phase) * 10;
            ctx.strokeStyle = k.hue;
            ctx.lineWidth = 4;
            ctx.lineCap = 'round';
            ctx.beginPath();
            ctx.moveTo(k.x, logicalH);
            ctx.quadraticCurveTo(k.x + sway * 0.6, logicalH - k.height * 0.55, k.x + sway, logicalH - k.height);
            ctx.stroke();
        });

        // 6. Sandy Seabed with Subtle Glow Caustics
        const sandGrad = ctx.createLinearGradient(0, logicalH - 28, 0, logicalH);
        sandGrad.addColorStop(0, 'rgba(12, 45, 72, 0.92)');
        sandGrad.addColorStop(1, '#041426');
        ctx.fillStyle = sandGrad;
        ctx.beginPath();
        ctx.moveTo(0, logicalH - 12);
        ctx.quadraticCurveTo(220, logicalH - 24, 460, logicalH - 14);
        ctx.quadraticCurveTo(680, logicalH - 4, logicalW, logicalH - 18);
        ctx.lineTo(logicalW, logicalH);
        ctx.lineTo(0, logicalH);
        ctx.closePath();
        ctx.fill();

        // 7. Rising Bubbles
        sim.bubbles.forEach((b) => {
            ctx.strokeStyle = 'rgba(186, 230, 253, 0.36)';
            ctx.fillStyle = 'rgba(186, 230, 253, 0.1)';
            ctx.lineWidth = 1;
            ctx.beginPath();
            ctx.arc(b.x, b.y, b.r, 0, Math.PI * 2);
            ctx.fill();
            ctx.stroke();
        });

        // 8. Aiming Sightline Laser
        const hookX = sim.boatX + 34;
        if (sim.hookState === 'idle' && missionStatus === 'playing') {
            ctx.save();
            ctx.setLineDash([4, 6]);
            ctx.strokeStyle = 'rgba(103, 232, 249, 0.25)';
            ctx.lineWidth = 1.3;
            ctx.beginPath();
            ctx.moveTo(hookX, sim.hookY + 12);
            ctx.lineTo(hookX, logicalH - 24);
            ctx.stroke();
            ctx.restore();
        }

        // 9. Pearls, Jellyfish Hazards & Swimming Fishes
        if (sim.pearl) this.drawPearl(ctx, sim.pearl, sim.time);
        sim.jellyfishes.forEach((j) => this.drawJellyfish(ctx, j, sim.time));
        sim.fishes.forEach((fish) => this.drawFish(ctx, fish, sim.time, false));

        // 10. Hunter Boat with Navigation Glow
        const boatSurfaceY = getWaveHeight(sim.boatX, sim.time);
        const boatSlope =
            (getWaveHeight(sim.boatX + 20, sim.time) - getWaveHeight(sim.boatX - 20, sim.time)) / 40;

        this.drawBoat(ctx, sim.boatX, boatSurfaceY, boatSlope, sim.caughtEntity, sim.hookState);

        // 11. Animated Ocean Surface Wave Crest
        ctx.save();
        ctx.beginPath();
        ctx.moveTo(0, getWaveHeight(0, sim.time));
        for (let x = 0; x <= logicalW; x += 12) {
            ctx.lineTo(x, getWaveHeight(x, sim.time));
        }
        ctx.strokeStyle = 'rgba(186, 230, 253, 0.58)';
        ctx.lineWidth = 2.2;
        ctx.stroke();
        ctx.restore();

        // 13. Fishing Line, Glowing Hook Lure & Hooked Entity
        const rodTipY = boatSurfaceY - 38 + (sim.caughtEntity ? 10 : 0);
        ctx.save();
        ctx.strokeStyle = activeLure.lineColor;
        ctx.lineWidth = 1.7;
        ctx.beginPath();
        ctx.moveTo(hookX, rodTipY);
        ctx.lineTo(hookX, sim.hookY);
        ctx.stroke();

        ctx.shadowColor = activeLure.glowColor;
        ctx.shadowBlur = 14;
        ctx.fillStyle = activeLure.hookColor;
        ctx.beginPath();
        ctx.arc(hookX, sim.hookY, 4.8, 0, Math.PI * 2);
        ctx.fill();

        ctx.strokeStyle = activeLure.hookColor;
        ctx.lineWidth = 2.4;
        ctx.lineCap = 'round';
        ctx.beginPath();
        ctx.arc(hookX - 3, sim.hookY + 5, 6.5, 0, Math.PI * 1.15);
        ctx.stroke();
        ctx.restore();

        if (sim.caughtEntity) {
            if (sim.caughtEntity.kind === 'pearl') {
                this.drawPearl(ctx, sim.caughtEntity, sim.time);
            } else {
                this.drawFish(ctx, sim.caughtEntity, sim.time, true);
            }
        }

        // 14. Splash Particles & Score Popups
        sim.particles.forEach((p) => {
            ctx.save();
            ctx.globalAlpha = Math.max(0, p.life);
            ctx.fillStyle = p.color;
            ctx.beginPath();
            ctx.arc(p.x, p.y, p.r, 0, Math.PI * 2);
            ctx.fill();
            ctx.restore();
        });

        sim.popups.forEach((pop) => {
            ctx.save();
            ctx.globalAlpha = Math.max(0, pop.life);
            ctx.font = `800 ${pop.size}px Outfit, sans-serif`;
            ctx.textAlign = 'center';
            ctx.fillStyle = 'rgba(2, 11, 24, 0.85)';
            ctx.fillText(pop.text, pop.x + 1.5, pop.y + 1.5);
            ctx.fillStyle = pop.color;
            ctx.fillText(pop.text, pop.x, pop.y);
            ctx.restore();
        });

        ctx.restore();
    },

    drawBoat(ctx, boatX, boatSurfaceY, boatSlope, caughtEntity, hookState) {
        ctx.save();
        ctx.translate(boatX, boatSurfaceY - 4);
        ctx.rotate(boatSlope * 0.75);

        // Water shadow under hull
        ctx.fillStyle = 'rgba(2, 11, 24, 0.38)';
        ctx.beginPath();
        ctx.ellipse(0, 8, 56, 7, 0, 0, Math.PI * 2);
        ctx.fill();

        // Boat Hull
        const hullGrad = ctx.createLinearGradient(0, -14, 0, 10);
        hullGrad.addColorStop(0, '#b45309');
        hullGrad.addColorStop(0.55, '#92400e');
        hullGrad.addColorStop(1, '#451a03');
        ctx.fillStyle = hullGrad;
        ctx.beginPath();
        ctx.moveTo(-58, -12);
        ctx.lineTo(62, -12);
        ctx.lineTo(44, 10);
        ctx.lineTo(-46, 10);
        ctx.closePath();
        ctx.fill();

        // Neon trim stripe
        ctx.fillStyle = '#22d3ee';
        ctx.fillRect(-51, -8, 105, 2.5);

        // Wheelhouse Cabin
        ctx.fillStyle = '#0f172a';
        ctx.beginPath();
        ctx.roundRect(-24, -34, 42, 22, [6, 6, 0, 0]);
        ctx.fill();

        ctx.fillStyle = '#334155';
        ctx.beginPath();
        ctx.roundRect(-28, -37, 50, 5, 3);
        ctx.fill();

        // Glowing Cabin Porthole
        ctx.save();
        ctx.shadowColor = '#fde047';
        ctx.shadowBlur = 10;
        ctx.fillStyle = '#fde047';
        ctx.beginPath();
        ctx.arc(-4, -23, 5.5, 0, Math.PI * 2);
        ctx.fill();
        ctx.restore();

        ctx.strokeStyle = '#64748b';
        ctx.lineWidth = 1.5;
        ctx.beginPath();
        ctx.arc(-4, -23, 5.5, 0, Math.PI * 2);
        ctx.stroke();

        // Beacon antenna light
        ctx.fillStyle = '#22d3ee';
        ctx.fillRect(-16, -45, 2, 8);
        ctx.beginPath();
        ctx.arc(-15, -46, 2.5, 0, Math.PI * 2);
        ctx.fill();

        // Fishing Rod
        const rodBend = caughtEntity ? 10 : (hookState === 'dropping' ? 3 : 0);
        ctx.strokeStyle = '#e2e8f0';
        ctx.lineWidth = 2.6;
        ctx.lineCap = 'round';
        ctx.beginPath();
        ctx.moveTo(16, -24);
        ctx.quadraticCurveTo(32, -40 + rodBend * 0.5, 34, -34 + rodBend);
        ctx.stroke();
        ctx.restore();
    },

    drawFish(ctx, fish, t, isHooked = false) {
        const { species, x, y, dir, phase } = fish;
        const wag = Math.sin(t * (isHooked ? 18 : 7.5) + phase);
        const isOracle = Boolean(species.isSpecial || species.id === 'oracle');

        ctx.save();
        ctx.translate(x, y);

        // PROMINENT HIGHLIGHT FOR SPECIAL ORACLE FISH (Rotating Aura + Glowing Badge)
        if (isOracle && !isHooked) {
            const pulse = 1 + Math.sin(t * 5) * 0.12;

            // 1. Rotating Golden Sunburst Rays
            ctx.save();
            ctx.rotate(t * 0.9);
            for (let r = 0; r < 8; r++) {
                ctx.rotate(Math.PI / 4);
                const rayGrad = ctx.createLinearGradient(0, 0, species.sizeX * 2.2, 0);
                rayGrad.addColorStop(0, 'rgba(253, 224, 71, 0.55)');
                rayGrad.addColorStop(1, 'rgba(251, 191, 36, 0)');
                ctx.fillStyle = rayGrad;
                ctx.beginPath();
                ctx.moveTo(0, -3);
                ctx.lineTo(species.sizeX * 2.1, -9);
                ctx.lineTo(species.sizeX * 2.1, 9);
                ctx.lineTo(0, 3);
                ctx.closePath();
                ctx.fill();
            }
            ctx.restore();

            // 2. Pulsing Double Golden Ring Halo
            ctx.save();
            ctx.strokeStyle = 'rgba(253, 224, 71, 0.85)';
            ctx.lineWidth = 2;
            ctx.shadowColor = '#fbbf24';
            ctx.shadowBlur = 18;
            ctx.beginPath();
            ctx.ellipse(0, 0, species.sizeX * 1.55 * pulse, species.sizeY * 1.8 * pulse, 0, 0, Math.PI * 2);
            ctx.stroke();

            // Orbiting Sparkles
            for (let s = 0; s < 3; s++) {
                const ang = t * 2.8 + (s * Math.PI * 2) / 3;
                const sx = Math.cos(ang) * (species.sizeX * 1.5);
                const sy = Math.sin(ang) * (species.sizeY * 1.7);
                ctx.fillStyle = '#fef9c3';
                ctx.beginPath();
                ctx.arc(sx, sy, 2.2, 0, Math.PI * 2);
                ctx.fill();
            }
            ctx.restore();

            // 3. High-Contrast Floating "SPECIAL API" Pill Tag
            const tagY = -species.sizeY - 22 + Math.sin(t * 4) * 2.5;
            ctx.save();
            ctx.fillStyle = 'rgba(2, 11, 24, 0.88)';
            ctx.strokeStyle = '#fde047';
            ctx.lineWidth = 1.4;
            ctx.beginPath();
            ctx.roundRect(-42, tagY - 10, 84, 15, 7);
            ctx.fill();
            ctx.stroke();

            ctx.font = '800 8.5px Outfit, sans-serif';
            ctx.textAlign = 'center';
            ctx.fillStyle = '#fde047';
            ctx.fillText('★ SPECIAL API', 0, tagY + 0.5);
            ctx.restore();
        }

        if (isHooked) ctx.rotate(dir > 0 ? -Math.PI / 2.2 : Math.PI / 2.2);
        if (dir < 0) ctx.scale(-1, 1);

        // Glow Aura for Special / Rare / Mythic species
        if (isOracle) {
            ctx.save();
            ctx.shadowColor = '#fbbf24';
            ctx.shadowBlur = 28;
            ctx.fillStyle = 'rgba(253, 224, 71, 0.52)';
            ctx.beginPath();
            ctx.ellipse(0, 0, species.sizeX * 1.35, species.sizeY * 1.45, 0, 0, Math.PI * 2);
            ctx.fill();
            ctx.restore();
        } else if (species.glow) {
            ctx.save();
            ctx.shadowColor = species.color;
            ctx.shadowBlur = species.rarity === 'Mythic' ? 18 : 10;
            ctx.fillStyle = species.glow;
            ctx.beginPath();
            ctx.ellipse(0, 0, species.sizeX * 1.05, species.sizeY * 1.15, 0, 0, Math.PI * 2);
            ctx.fill();
            ctx.restore();
        }

        // Tail Fin
        ctx.fillStyle = species.accentColor;
        ctx.beginPath();
        ctx.moveTo(-species.sizeX * 0.72, 0);
        ctx.quadraticCurveTo(
            -species.sizeX * 1.25,
            -species.sizeY * 0.85 + wag * (species.sizeY * 0.25),
            -species.sizeX * 1.45,
            -species.sizeY * 0.75 + wag * (species.sizeY * 0.3)
        );
        ctx.quadraticCurveTo(
            -species.sizeX * 1.15,
            wag * (species.sizeY * 0.1),
            -species.sizeX * 1.45,
            species.sizeY * 0.75 + wag * (species.sizeY * 0.3)
        );
        ctx.closePath();
        ctx.fill();

        // Dorsal Fin
        ctx.fillStyle = species.accentColor;
        ctx.beginPath();
        ctx.moveTo(-species.sizeX * 0.25, -species.sizeY * 0.78);
        ctx.quadraticCurveTo(0, -species.sizeY * 1.45 + wag * (species.sizeY * 0.1), species.sizeX * 0.22, -species.sizeY * 0.8);
        ctx.closePath();
        ctx.fill();

        // Fish Body Gradient
        const bodyGrad = ctx.createLinearGradient(0, -species.sizeY, 0, species.sizeY);
        bodyGrad.addColorStop(0, species.accentColor);
        bodyGrad.addColorStop(0.45, species.color);
        bodyGrad.addColorStop(1, species.bellyColor);

        ctx.fillStyle = bodyGrad;
        ctx.beginPath();
        ctx.ellipse(0, 0, species.sizeX, species.sizeY, 0, 0, Math.PI * 2);
        ctx.fill();

        // Optional Pattern Stripes
        if (species.stripeColor) {
            ctx.fillStyle = species.stripeColor;
            ctx.globalAlpha = 0.7;
            ctx.fillRect(-species.sizeX * 0.25, -species.sizeY * 0.75, species.sizeX * 0.16, species.sizeY * 1.5);
            ctx.fillRect(species.sizeX * 0.12, -species.sizeY * 0.78, species.sizeX * 0.14, species.sizeY * 1.52);
            ctx.globalAlpha = 1;
        }

        // Eye
        const eyeX = species.sizeX * 0.56;
        const eyeY = -species.sizeY * 0.22;
        const eyeR = Math.max(2.2, species.sizeY * 0.22);
        ctx.fillStyle = '#ffffff';
        ctx.beginPath();
        ctx.arc(eyeX, eyeY, eyeR, 0, Math.PI * 2);
        ctx.fill();

        ctx.fillStyle = '#020617';
        ctx.beginPath();
        ctx.arc(eyeX + eyeR * 0.25, eyeY, eyeR * 0.5, 0, Math.PI * 2);
        ctx.fill();

        ctx.restore();
    },

    drawJellyfish(ctx, jelly, t) {
        const pulse = Math.sin(t * 3.5 + jelly.phase);
        ctx.save();
        ctx.translate(jelly.x, jelly.y);

        const halo = ctx.createRadialGradient(0, 0, 6, 0, 0, 38);
        halo.addColorStop(0, 'rgba(244, 63, 94, 0.34)');
        halo.addColorStop(1, 'rgba(244, 63, 94, 0)');
        ctx.fillStyle = halo;
        ctx.beginPath();
        ctx.arc(0, 0, 38, 0, Math.PI * 2);
        ctx.fill();

        ctx.strokeStyle = 'rgba(251, 113, 133, 0.8)';
        ctx.lineWidth = 2;
        for (let i = -2; i <= 2; i++) {
            ctx.beginPath();
            ctx.moveTo(i * 5.5, 4);
            ctx.quadraticCurveTo(i * 7 + pulse * 5, 18, i * 5 - pulse * 4, 30 + Math.abs(i) * 2);
            ctx.stroke();
        }

        const bellGrad = ctx.createLinearGradient(0, -20, 0, 8);
        bellGrad.addColorStop(0, '#f43f5e');
        bellGrad.addColorStop(1, '#fb7185');
        ctx.fillStyle = bellGrad;
        ctx.beginPath();
        ctx.arc(0, 4, 18 + pulse * 1.8, Math.PI, 0);
        ctx.closePath();
        ctx.fill();

        ctx.restore();
    },

    drawPearl(ctx, pearl, t) {
        const glow = 0.75 + Math.sin(t * 4 + pearl.phase) * 0.25;
        ctx.save();
        ctx.translate(pearl.x, pearl.y + Math.sin(t * 2 + pearl.phase) * 4);

        const aura = ctx.createRadialGradient(0, 0, 4, 0, 0, 26);
        aura.addColorStop(0, `rgba(253, 224, 71, ${0.55 * glow})`);
        aura.addColorStop(1, 'rgba(253, 224, 71, 0)');
        ctx.fillStyle = aura;
        ctx.beginPath();
        ctx.arc(0, 0, 26, 0, Math.PI * 2);
        ctx.fill();

        ctx.fillStyle = '#0f766e';
        ctx.beginPath();
        ctx.ellipse(0, 7, 15, 6, 0, 0, Math.PI * 2);
        ctx.fill();

        const pearlGrad = ctx.createRadialGradient(-3, -3, 1, 0, 0, 10);
        pearlGrad.addColorStop(0, '#ffffff');
        pearlGrad.addColorStop(0.55, '#fef08a');
        pearlGrad.addColorStop(1, '#38bdf8');
        ctx.fillStyle = pearlGrad;
        ctx.beginPath();
        ctx.arc(0, 0, 9.5, 0, Math.PI * 2);
        ctx.fill();

        ctx.restore();
    }
};

window.OceanRenderer = OceanRenderer;
