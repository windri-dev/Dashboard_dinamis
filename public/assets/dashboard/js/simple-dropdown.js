// Simple dropdown test script
console.log('✅ Simple test script loaded!');

document.addEventListener('DOMContentLoaded', function() {
    console.log('✅ DOM Content Loaded!');
    
    // Find all dropdowns
    const dropdowns = document.querySelectorAll('.dropdown');
    console.log('Found dropdowns:', dropdowns.length);
    
    // Add click listeners to each dropdown
    dropdowns.forEach((dropdown, index) => {
        console.log(`Processing dropdown ${index + 1}`);
        
        const header = dropdown.querySelector('.dropdown-header');
        const content = dropdown.querySelector('.dropdown-content');
        const icon = dropdown.querySelector('.dropdown-icon');
        
        console.log(`Dropdown ${index + 1} elements:`, {
            header: !!header,
            content: !!content,
            icon: !!icon
        });
        
        if (header && content) {
            header.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                
                console.log(`🎯 Dropdown ${index + 1} clicked!`);
                
                const isActive = dropdown.classList.contains('active');
                console.log('Current state:', isActive ? 'active' : 'inactive');
                
                if (isActive) {
                    // Close dropdown
                    dropdown.classList.remove('active');
                    content.style.maxHeight = '0px';
                    if (icon) icon.classList.remove('rotate');
                    console.log('🔒 Dropdown closed');
                } else {
                    // Close all other dropdowns
                    dropdowns.forEach(otherDropdown => {
                        if (otherDropdown !== dropdown) {
                            otherDropdown.classList.remove('active');
                            const otherContent = otherDropdown.querySelector('.dropdown-content');
                            const otherIcon = otherDropdown.querySelector('.dropdown-icon');
                            if (otherContent) otherContent.style.maxHeight = '0px';
                            if (otherIcon) otherIcon.classList.remove('rotate');
                        }
                    });
                    
                    // Open this dropdown
                    dropdown.classList.add('active');
                    const height = content.scrollHeight;
                    content.style.maxHeight = height + 'px';
                    if (icon) icon.classList.add('rotate');
                    console.log(`🔓 Dropdown opened with height: ${height}px`);
                }
            });
            
            console.log(`✅ Event listener attached to dropdown ${index + 1}`);
        } else {
            console.warn(`❌ Missing elements in dropdown ${index + 1}`);
        }
    });
    
    console.log('🎉 All dropdowns processed!');
});