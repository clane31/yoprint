// Upload status tracking
window.uploadTracking = {
    init(batchId, filename) {
        const channel = window.Echo.channel('csv-processing');
        
        channel.listen('.status-updated', (data) => {
            if (data.batchId === batchId) {
                this.updateStatus(data);
            }
        });

        // Show initial pending status
        this.updateStatus({
            status: 'pending',
            filename: filename,
            progress: 0,
            message: 'Waiting to process...'
        });
    },

    updateStatus(data) {
        const statusElement = document.querySelector(`[data-batch-id="${data.batchId}"]`);
        if (!statusElement) return;

        // Update status badge
        const badgeElement = statusElement.querySelector('.status-badge');
        if (badgeElement) {
            badgeElement.className = `status-badge status-${data.status}`;
            badgeElement.textContent = data.status.toUpperCase();
        }

        // Update progress bar if exists
        const progressBar = statusElement.querySelector('.progress-bar');
        if (progressBar) {
            progressBar.style.width = `${data.progress}%`;
            progressBar.setAttribute('aria-valuenow', data.progress);
        }

        // Update message
        const messageElement = statusElement.querySelector('.status-message');
        if (messageElement && data.message) {
            messageElement.textContent = data.message;
        }

        // If completed or failed, refresh the list
        if (data.status === 'completed' || data.status === 'failed') {
            setTimeout(() => {
                window.location.reload();
            }, 2000);
        }
    }
};