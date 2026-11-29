const residentEmailInput = document.getElementById('resident_email');
residentEmailInput.value = sessionStorage.getItem('smartSweepEmail') ?? '';
