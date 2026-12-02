/**
 * Exclusive Single-Open Accordion Controller
 * File: frontend/js/accordion.js
 * 
 * Demonstrates:
 * - Theme B (Event-Driven Programming): Listens to <details> toggle events.
 * - Theme A (Low Coupling & High Cohesion): Shared between gear.php and profile.php
 *   so only one accordion section remains open at any time.
 */

document.addEventListener('DOMContentLoaded', () => {
    const stacks = document.querySelectorAll('.accordion-stack');

    stacks.forEach((stack) => {
        const items = stack.querySelectorAll('.accordion-card');

        items.forEach((item) => {
            const summary = item.querySelector('.accordion-summary');
            if (summary) {
                summary.addEventListener('click', () => {
                    if (window.soundEngine) {
                        window.soundEngine.ensureContext();
                        window.soundEngine.playClick();
                    }
                });
            }

            item.addEventListener('toggle', () => {
                if (!item.open) return;

                items.forEach((other) => {
                    if (other !== item && other.open) {
                        other.open = false;
                    }
                });
            });
        });
    });
});
