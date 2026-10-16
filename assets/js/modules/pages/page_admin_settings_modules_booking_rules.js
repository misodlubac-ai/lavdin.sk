document.getElementById('requireDeposit')?.addEventListener('change', function() {
        document.getElementById('depositPercentGroup').style.display = this.checked ? 'block' : 'none';
    });
