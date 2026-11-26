/**
 * Action Dropdown Toggle Handler
 * Handles dropdown functionality for action buttons in tables
 * 
 * Usage: Just include this script and it will automatically work
 * for any element with .action-toggle class
 */

document.addEventListener('DOMContentLoaded', function() {
    console.log('🔧 Action Dropdown Handler Loading...');
    
    // Check if elements exist
    const toggleButtons = document.querySelectorAll('.action-toggle-btn');
    const dropdowns = document.querySelectorAll('.action-dropdown');
    
    console.log(`Found ${toggleButtons.length} toggle buttons and ${dropdowns.length} dropdowns`);
    
    // Action Dropdown Toggle Handler
    document.addEventListener('click', function(e) {
        // Debug logging
        if (e.target.closest('.action-toggle-btn')) {
            console.log('Toggle button clicked');
        }
        
        // Close all dropdowns first when clicking outside
        if (!e.target.closest('.action-toggle')) {
            document.querySelectorAll('.action-toggle.active').forEach(toggle => {
                toggle.classList.remove('active');
            });
            return;
        }
        
        // If clicked on toggle button, toggle that dropdown
        if (e.target.closest('.action-toggle-btn')) {
            e.preventDefault();
            e.stopPropagation();
            
            const toggle = e.target.closest('.action-toggle');
            const isCurrentlyActive = toggle.classList.contains('active');
            
            // Close all other dropdowns
            document.querySelectorAll('.action-toggle.active').forEach(otherToggle => {
                if (otherToggle !== toggle) {
                    otherToggle.classList.remove('active');
                }
            });
            
            // Toggle current dropdown
            if (isCurrentlyActive) {
                toggle.classList.remove('active');
            } else {
                toggle.classList.add('active');
            }
            
            return;
        }
        
        // If clicked on dropdown item that's a button/form, let it proceed
        if (e.target.closest('.action-dropdown-item')) {
            // For form submissions and links, let them work normally
            // The dropdown will close naturally
            return;
        }
    });
    
    // Close dropdown on Escape key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            document.querySelectorAll('.action-toggle.active').forEach(toggle => {
                toggle.classList.remove('active');
            });
        }
    });
    
    // Optional: Close dropdown when scrolling
    window.addEventListener('scroll', function() {
        document.querySelectorAll('.action-toggle.active').forEach(toggle => {
            toggle.classList.remove('active');
        });
    });
    
    // Close dropdown when modal opens
    document.addEventListener('shown.bs.modal', function() {
        document.querySelectorAll('.action-toggle.active').forEach(toggle => {
            toggle.classList.remove('active');
        });
    });
    
    // Close dropdown when clicking modal backdrop
    document.addEventListener('click', function(e) {
        if (e.target.classList.contains('modal') || e.target.classList.contains('modal-backdrop')) {
            document.querySelectorAll('.action-toggle.active').forEach(toggle => {
                toggle.classList.remove('active');
            });
        }
    });
    
    console.log('✅ Action Dropdown Handler Ready!');
});