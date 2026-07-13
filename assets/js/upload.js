(function () {
    const dropzone = document.getElementById('dropzone');
    const fileInput = document.getElementById('fileInput');
    const remoteForm = document.getElementById('remoteUploadForm');
    const progressBar = document.getElementById('progressBar');
    const progress = document.getElementById('progress');

    function formatBytes(bytes) {
        const units = ['B', 'KB', 'MB', 'GB', 'TB'];
        if (bytes <= 0) return '0 B';
        const pow = Math.min(Math.floor(Math.log(bytes) / Math.log(1024)), units.length - 1);
        return (bytes / Math.pow(1024, pow)).toFixed(2) + ' ' + units[pow];
    }

    if (dropzone && fileInput) {
        dropzone.addEventListener('click', () => fileInput.click());
        dropzone.addEventListener('dragover', (e) => { e.preventDefault(); dropzone.classList.add('dragover'); });
        dropzone.addEventListener('dragleave', () => dropzone.classList.remove('dragover'));
        dropzone.addEventListener('drop', (e) => {
            e.preventDefault();
            dropzone.classList.remove('dragover');
            fileInput.files = e.dataTransfer.files;
            promptUploadDetails(fileInput.files[0], false);
        });
        fileInput.addEventListener('change', () => promptUploadDetails(fileInput.files[0], false));
    }

    if (remoteForm) {
        remoteForm.addEventListener('submit', (e) => {
            e.preventDefault();
            const remoteUrl = document.getElementById('remoteUrl').value;
            promptUploadDetails(null, true, remoteUrl);
        });
    }

    function promptUploadDetails(file, isRemote = false, remoteUrl = '') {
        if (!isRemote && file && window.MAX_UPLOAD_BYTES && file.size > window.MAX_UPLOAD_BYTES) {
            Swal.fire('Too large', `Max file size is ${formatBytes(window.MAX_UPLOAD_BYTES)}.`, 'error');
            return;
        }

        Swal.fire({
            title: 'File Details',
            html: `
                <input id="swal-title" class="swal2-input" placeholder="Title" required>
                <textarea id="swal-description" class="swal2-textarea" placeholder="Description" required></textarea>
            `,
            confirmButtonText: 'Upload',
            preConfirm: () => {
                const title = document.getElementById('swal-title').value;
                const description = document.getElementById('swal-description').value;
                if (!title || !description) {
                    Swal.showValidationMessage('Please fill in all fields');
                    return false;
                }
                return { title, description };
            }
        }).then((result) => {
            if (!result.isConfirmed) return;

            const formData = new FormData();
            formData.append('title', result.value.title);
            formData.append('description', result.value.description);
            formData.append('csrf_token', window.CSRF_TOKEN || '');
            if (isRemote) {
                formData.append('remote_url', remoteUrl);
            } else {
                formData.append('file', file);
            }

            const xhr = new XMLHttpRequest();
            xhr.open('POST', 'upload.php', true);

            progressBar.style.display = 'block';
            xhr.upload.onprogress = (e) => {
                if (e.lengthComputable) {
                    const percent = Math.round((e.loaded / e.total) * 100);
                    progress.style.width = percent + '%';
                    progress.textContent = percent + '%';
                }
            };

            xhr.onload = () => {
                progressBar.style.display = 'none';
                if (xhr.status === 200 && xhr.responseText === 'success') {
                    Swal.fire('Success', 'File uploaded!', 'success').then(() => location.reload());
                } else {
                    Swal.fire('Error', xhr.responseText || 'Upload failed.', 'error');
                }
            };
            xhr.onerror = () => {
                progressBar.style.display = 'none';
                Swal.fire('Error', 'Network error during upload.', 'error');
            };
            xhr.send(formData);
        });
    }

    // Public/private share toggle
    document.querySelectorAll('.toggle-share-btn').forEach((btn) => {
        btn.addEventListener('click', () => {
            const fileId = btn.dataset.fileId;
            fetch('toggle_share.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `file_id=${encodeURIComponent(fileId)}&csrf_token=${encodeURIComponent(window.CSRF_TOKEN || '')}`
            })
                .then((r) => r.json())
                .then((data) => {
                    if (data.error) {
                        Swal.fire('Error', data.error, 'error');
                        return;
                    }
                    location.reload();
                })
                .catch(() => Swal.fire('Error', 'Could not update sharing.', 'error'));
        });
    });

    document.querySelectorAll('.copy-link-btn').forEach((btn) => {
        btn.addEventListener('click', () => {
            const link = btn.dataset.link;
            navigator.clipboard.writeText(link).then(() => {
                Swal.fire({ icon: 'success', title: 'Link copied!', timer: 1200, showConfirmButton: false });
            });
        });
    });
})();
