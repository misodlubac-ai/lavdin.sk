/**
 * Lavdin Skeletons
 * Recreated from absolute scratch to provide smooth, race-condition free skeleton injection.
 */
(function() {
    "use strict";

    // Track active injections to avoid race conditions with incoming AJAX
    let activeSkeletonInjectionId = 0;

    window.LavdinSkeletons = {
        renderkatalogSkeleton: function(arg1, arg2, container, arg4) {
            if (!container) return;
            
            const currentId = ++activeSkeletonInjectionId;
            
            requestAnimationFrame(() => {
                // Race condition check: If another transition happened, abort.
                if (currentId !== activeSkeletonInjectionId) return;

                const skeletonHTML = `
                <div class="page-body" style="opacity: 1; transition: opacity 0.3s ease; width: 100%;">
                    <div class="container-fluid dashboard-page-container" style="max-width: 1400px; padding-top: 1.5rem;">
                        <!-- Hero Banner Skeleton -->
                        <div class="ent-skeleton mb-4 mt-2" style="border-radius: 24px; height: 220px; width: 100%;"></div>

                        <div class="row g-4">
                            <!-- Sidebar Skeleton -->
                            <div class="col-lg-3 d-none d-lg-block">
                                <div class="ent-skeleton" style="height: 550px; border-radius: 16px; width: 100%;"></div>
                            </div>
                            
                            <!-- Main Content Skeleton -->
                            <div class="col-lg-9 col-12">
                                <!-- Categories Scroller Skeleton -->
                                <div class="d-flex gap-2 mb-4 pb-2 overflow-hidden">
                                    <div class="ent-skeleton" style="height: 42px; width: 80px; border-radius: 30px; flex-shrink: 0;"></div>
                                    <div class="ent-skeleton" style="height: 42px; width: 120px; border-radius: 30px; flex-shrink: 0;"></div>
                                    <div class="ent-skeleton" style="height: 42px; width: 150px; border-radius: 30px; flex-shrink: 0;"></div>
                                    <div class="ent-skeleton" style="height: 42px; width: 90px; border-radius: 30px; flex-shrink: 0;"></div>
                                </div>

                                <!-- Title Skeleton -->
                                <div class="d-flex align-items-center justify-content-between mb-4">
                                    <div class="ent-skeleton" style="height: 32px; width: 250px; border-radius: 8px;"></div>
                                </div>

                                <!-- Cards Grid Skeleton -->
                                <div class="row g-4 justify-content-center">
                                    ${Array.from({length: 8}).map(() => `
                                        <div class="col-sm-6 col-lg-4 col-xl-3">
                                            <div class="ent-skeleton" style="height: 380px; border-radius: 16px; width: 100%;"></div>
                                        </div>
                                    `).join('')}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>`;
                
                container.innerHTML = skeletonHTML;
            });
        },

        renderBookingSkeleton: function(container) {
            if (!container) return;
            
            const currentId = ++activeSkeletonInjectionId;
            
            requestAnimationFrame(() => {
                if (currentId !== activeSkeletonInjectionId) return;

                const skeletonHTML = `
                <div class="booking-wrapper container-fluid py-5" style="opacity: 1; transition: opacity 0.3s ease; width: 100%;">
                    <div class="row g-4 g-lg-5">
                        <div class="col-lg-8">
                            <div class="booking-wizard-box p-3 p-md-5" style="background: var(--color-bg-card, #fff); border-radius: 20px; border: 1px solid var(--booking-border, rgba(0,0,0,0.1));">
                                <!-- Header -->
                                <div class="ent-skeleton" style="height: 40px; width: 350px; margin-bottom: 12px; border-radius: 8px;"></div>
                                <div class="ent-skeleton" style="height: 20px; width: 250px; margin-bottom: 40px; border-radius: 8px;"></div>
                                
                                <!-- Stepper -->
                                <div class="ent-skeleton" style="height: 60px; width: 100%; margin-bottom: 50px; border-radius: 30px;"></div>
                                
                                <!-- Content Area: Title -->
                                <div class="ent-skeleton" style="height: 24px; width: 250px; margin: 0 auto 30px auto; border-radius: 8px;"></div>
                                
                                <!-- Search bar -->
                                <div class="ent-skeleton" style="height: 48px; width: 100%; margin-bottom: 30px; border-radius: 8px;"></div>

                                <!-- Cards Grid -->
                                <div class="row g-4">
                                    <div class="col-md-6"><div class="ent-skeleton" style="height: 120px; width: 100%; border-radius: 12px;"></div></div>
                                    <div class="col-md-6"><div class="ent-skeleton" style="height: 120px; width: 100%; border-radius: 12px;"></div></div>
                                    <div class="col-md-6"><div class="ent-skeleton" style="height: 120px; width: 100%; border-radius: 12px;"></div></div>
                                    <div class="col-md-6"><div class="ent-skeleton" style="height: 120px; width: 100%; border-radius: 12px;"></div></div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-lg-4 d-none d-lg-block">
                            <div class="booking-summary-sidebar sticky-top" style="top: 100px;">
                                <div class="summary-card" style="background: var(--color-bg-card, #fff); border-radius: 20px; border: 1px solid var(--booking-border, rgba(0,0,0,0.1)); padding: 30px;">
                                    <div class="ent-skeleton" style="height: 28px; width: 60%; margin-bottom: 30px; border-radius: 8px;"></div>
                                    <div class="ent-skeleton" style="height: 65px; width: 100%; margin-bottom: 15px; border-radius: 12px;"></div>
                                    <div class="ent-skeleton" style="height: 65px; width: 100%; margin-bottom: 15px; border-radius: 12px;"></div>
                                    <div class="ent-skeleton" style="height: 65px; width: 100%; margin-bottom: 15px; border-radius: 12px;"></div>
                                    <div class="ent-skeleton" style="height: 65px; width: 100%; margin-bottom: 15px; border-radius: 12px;"></div>
                                    <div class="ent-skeleton mt-4" style="height: 35px; width: 100%; border-radius: 8px; border-top: 1px solid var(--color-border-main, rgba(0,0,0,0.1)); padding-top: 15px; box-sizing: content-box;"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>`;
                container.innerHTML = skeletonHTML;
            });
        }
    };
})();
