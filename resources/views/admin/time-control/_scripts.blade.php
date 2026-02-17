<script>
    // Initialize Lucide icons
    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    }

    // Auto-refresh time display every minute (disabled during calendar interaction)
    let autoRefreshInterval = setInterval(() => {
        location.reload();
    }, 60000);

    // Pause auto-refresh when interacting with calendar
    function pauseAutoRefresh() {
        if (autoRefreshInterval) {
            clearInterval(autoRefreshInterval);
            console.log('Auto-refresh paused for calendar interaction');
            
            // Resume after 2 minutes of no interaction
            setTimeout(() => {
                autoRefreshInterval = setInterval(() => {
                    location.reload();
                }, 60000);
                console.log('Auto-refresh resumed');
            }, 120000);
        }
    }

    // Office days checkbox styling update
    document.addEventListener('DOMContentLoaded', function() {
        const checkboxes = document.querySelectorAll('input[name="office_days[]"]');
        checkboxes.forEach(checkbox => {
            checkbox.addEventListener('change', function() {
                const label = this.closest('label');
                if (this.checked) {
                    label.classList.remove('bg-gray-50', 'border-gray-200', 'text-gray-600', 'hover:bg-gray-100');
                    label.classList.add('bg-green-100', 'border-green-500', 'text-green-800');
                } else {
                    label.classList.remove('bg-green-100', 'border-green-500', 'text-green-800');
                    label.classList.add('bg-gray-50', 'border-gray-200', 'text-gray-600', 'hover:bg-gray-100');
                }
            });
        });

        // Calendar functionality
        initializeCalendar();
    });

    // Calendar state
    let currentCalendarYear = {{ $currentYear }};
    let currentCalendarMonth = {{ $currentMonth }};
    let customNonWorkingDays = @json($customNonWorkingDays);
    const officeDays = @json($timeInfo['office_days']);
    const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

    function initializeCalendar() {
        console.log('Initializing calendar...');
        console.log('CSRF Token:', csrfToken);
        console.log('Office Days:', officeDays);
        console.log('Custom Non-Working Days:', customNonWorkingDays);
        
        renderCalendar();
        
        document.getElementById('prevMonth').addEventListener('click', () => {
            console.log('Previous month clicked');
            currentCalendarMonth--;
            if (currentCalendarMonth < 1) {
                currentCalendarMonth = 12;
                currentCalendarYear--;
            }
            loadCustomDaysAndRender();
        });

        document.getElementById('nextMonth').addEventListener('click', () => {
            console.log('Next month clicked');
            currentCalendarMonth++;
            if (currentCalendarMonth > 12) {
                currentCalendarMonth = 1;
                currentCalendarYear++;
            }
            loadCustomDaysAndRender();
        });
    }

    async function loadCustomDaysAndRender() {
        try {
            const response = await fetch(`{{ route('admin.time-control.custom-days.get') }}?year=${currentCalendarYear}&month=${currentCalendarMonth}`);
            const data = await response.json();
            if (data.success) {
                customNonWorkingDays = data.customDays;
                renderCalendar();
            }
        } catch (error) {
            console.error('Failed to load custom days:', error);
            renderCalendar();
        }
    }

    function renderCalendar() {
        const monthNames = ['January', 'February', 'March', 'April', 'May', 'June', 
                           'July', 'August', 'September', 'October', 'November', 'December'];
        
        document.getElementById('currentMonthYear').textContent = 
            `${monthNames[currentCalendarMonth - 1]} ${currentCalendarYear}`;

        const firstDay = new Date(currentCalendarYear, currentCalendarMonth - 1, 1);
        const lastDay = new Date(currentCalendarYear, currentCalendarMonth, 0);
        const daysInMonth = lastDay.getDate();
        const startingDayOfWeek = firstDay.getDay();

        const today = new Date();
        const todayString = `${today.getFullYear()}-${String(today.getMonth() + 1).padStart(2, '0')}-${String(today.getDate()).padStart(2, '0')}`;

        let calendarHTML = '';

        // Empty cells before first day
        for (let i = 0; i < startingDayOfWeek; i++) {
            calendarHTML += '<div class="p-4 border-r border-b border-gray-200 bg-gray-50"></div>';
        }

        // Days of the month
        for (let day = 1; day <= daysInMonth; day++) {
            const dateString = `${currentCalendarYear}-${String(currentCalendarMonth).padStart(2, '0')}-${String(day).padStart(2, '0')}`;
            const dayOfWeek = new Date(currentCalendarYear, currentCalendarMonth - 1, day).getDay();
            
            const isToday = dateString === todayString;
            const isCustomNonWorking = customNonWorkingDays.includes(dateString);
            const isOfficeDay = officeDays.includes(dayOfWeek);
            
            let classes = 'calendar-day p-4 border-r border-b border-gray-200 text-center cursor-pointer hover:bg-blue-50 active:bg-blue-100 transition-colors duration-200';
            let dayClasses = 'inline-flex items-center justify-center w-10 h-10 rounded-full font-semibold pointer-events-none select-none';
            
            if (isCustomNonWorking) {
                dayClasses += ' bg-red-100 border-2 border-red-500 text-red-800';
            } else if (isToday) {
                dayClasses += ' bg-blue-100 border-2 border-blue-500 text-blue-800';
            } else if (!isOfficeDay) {
                dayClasses += ' bg-gray-100 text-gray-500';
            } else {
                dayClasses += ' bg-white border border-gray-300 text-gray-800 hover:border-gray-400';
            }

            calendarHTML += `
                <div class="${classes}" data-date="${dateString}">
                    <div class="${dayClasses}">
                        ${day}
                    </div>
                </div>
            `;
        }

        // Fill remaining cells
        const totalCells = startingDayOfWeek + daysInMonth;
        const remainingCells = totalCells % 7 === 0 ? 0 : 7 - (totalCells % 7);
        for (let i = 0; i < remainingCells; i++) {
            calendarHTML += '<div class="p-4 border-r border-b border-gray-200 bg-gray-50"></div>';
        }

        document.getElementById('calendarDays').innerHTML = calendarHTML;
        
        // Attach click event listeners using event delegation
        const calendarContainer = document.getElementById('calendarDays');
        const oldListener = calendarContainer._clickListener;
        if (oldListener) {
            calendarContainer.removeEventListener('click', oldListener);
        }
        
        const clickListener = function(event) {
            console.log('Calendar clicked!', event.target);
            const dayElement = event.target.closest('.calendar-day');
            console.log('Day element found:', dayElement);
            
            if (dayElement && dayElement.dataset.date) {
                const clickedDate = dayElement.dataset.date;
                console.log('Toggling date:', clickedDate);
                toggleDay(clickedDate);
            } else {
                console.log('No valid day element found');
            }
        };
        
        calendarContainer._clickListener = clickListener;
        calendarContainer.addEventListener('click', clickListener);
        console.log('Calendar rendered with', daysInMonth, 'days. Click listener attached.');
        
        // Reinitialize Lucide icons
        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }
    }

    async function toggleDay(dateString) {
        console.log('toggleDay called with:', dateString);
        pauseAutoRefresh(); // Pause auto-refresh during interaction
        
        if (!csrfToken) {
            console.error('CSRF token is missing!');
            alert('Error: Security token is missing. Please refresh the page.');
            return;
        }
        
        const date = new Date(dateString);
        const formattedDate = date.toLocaleDateString('en-US', { 
            weekday: 'long',
            month: 'long', 
            day: 'numeric', 
            year: 'numeric' 
        });
        console.log('Formatted date:', formattedDate);
        
        if (!customNonWorkingDays.includes(dateString)) {
            // Show modal for adding
            console.log('Date is NOT in custom non-working days, showing add modal...');
            document.getElementById('modalDateDisplay').value = formattedDate;
            document.getElementById('modalDateValue').value = dateString;
            document.getElementById('modalDescription').value = '';
            
            // Store the date in a global variable for the submit function
            window.currentTogglingDate = dateString;
            
            window.customDayModal.showModal();
            
            // Reinitialize lucide icons in modal
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }
        } else {
            // Show modal for removal
            console.log('Date IS in custom non-working days, showing remove modal...');
            document.getElementById('removeModalDateDisplay').value = formattedDate;
            
            // Store the date in a global variable for the submit function
            window.currentTogglingDate = dateString;
            
            window.removeCustomDayModal.showModal();
            
            // Reinitialize lucide icons in modal
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }
        }
    }

    async function submitCustomDay() {
        const dateString = window.currentTogglingDate;
        const description = document.getElementById('modalDescription').value.trim();
        
        console.log('Submitting custom day:', dateString, 'with description:', description);
        
        // Close modal
        window.customDayModal.close();
        
        // Process the toggle
        await processToggleDay(dateString, description || null);
    }

    async function confirmRemoveCustomDay() {
        const dateString = window.currentTogglingDate;
        
        console.log('Confirming removal of custom day:', dateString);
        
        // Close modal
        window.removeCustomDayModal.close();
        
        // Process the toggle (removal)
        await processToggleDay(dateString, null);
    }

    async function processToggleDay(dateString, description) {
        console.log('Sending request to server...');
        console.log('URL:', '{{ route('admin.time-control.custom-days.toggle') }}');
        console.log('Request body:', { date: dateString, description: description });

        try {
            const response = await fetch('{{ route('admin.time-control.custom-days.toggle') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    date: dateString,
                    description: description
                })
            });

            console.log('Response status:', response.status);
            console.log('Response ok:', response.ok);

            if (!response.ok) {
                const errorText = await response.text();
                console.error('Server error response:', errorText);
                throw new Error(`Server returned ${response.status}: ${errorText}`);
            }

            const data = await response.json();
            console.log('Response data:', data);
            
            if (data.success) {
                console.log('Success! Added:', data.added);
                if (data.added) {
                    customNonWorkingDays.push(dateString);
                } else {
                    customNonWorkingDays = customNonWorkingDays.filter(d => d !== dateString);
                }
                renderCalendar();
                
                // Show success message
                showNotification(data.message, 'success');
            } else {
                console.error('Server returned success=false:', data);
                showNotification(data.message || 'Failed to update', 'error');
            }
        } catch (error) {
            console.error('Error toggling day:', error);
            console.error('Error stack:', error.stack);
            showNotification('Failed to update: ' + error.message, 'error');
        }
    }

    function showNotification(message, type) {
        const bgColor = type === 'success' ? 'bg-green-500' : 'bg-red-500';
        const notification = document.createElement('div');
        notification.className = `fixed top-4 right-4 ${bgColor} text-white px-6 py-3 rounded-lg shadow-lg z-50 flex items-center gap-2`;
        notification.innerHTML = `
            <i data-lucide="${type === 'success' ? 'check-circle' : 'alert-circle'}" class="w-5 h-5"></i>
            <span>${message}</span>
        `;
        document.body.appendChild(notification);
        
        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }
        
        setTimeout(() => {
            notification.remove();
        }, 3000);
    }
</script>
