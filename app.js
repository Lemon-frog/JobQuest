const jobSearchInput = document.querySelector('#job-search');
const jobCards = [...document.querySelectorAll('[data-job-card]')];
const emptyState = document.querySelector('#job-empty-state');
const jobModal = document.querySelector('#job-details-modal');
const applyModal = document.querySelector('#apply-modal');
const postJobForm = document.querySelector('#post-job-form');
const statusSelects = [...document.querySelectorAll('[data-status-select]')];
const appBaseUrl = document.body?.dataset.appBaseUrl || '';

const toggleModal = (modal, isOpen) => {
    if (!modal) {
        return;
    }

    modal.classList.toggle('hidden', !isOpen);
    modal.setAttribute('aria-hidden', isOpen ? 'false' : 'true');
};

if (jobSearchInput && jobCards.length) {
    jobSearchInput.addEventListener('input', (event) => {
        const term = event.target.value.trim().toLowerCase();
        let visibleCount = 0;

        jobCards.forEach((card) => {
            const title = card.dataset.title.toLowerCase();
            const skills = card.dataset.skills.toLowerCase();
            const visible = title.includes(term) || skills.includes(term);

            card.classList.toggle('hidden', !visible);

            if (visible) {
                visibleCount += 1;
            }
        });

        if (emptyState) {
            emptyState.classList.toggle('hidden', visibleCount !== 0);
        }
    });
}

jobCards.forEach((card) => {
    const viewButton = card.querySelector('[data-open-job-modal]');
    const applyButton = card.querySelector('[data-open-apply-modal]');

    if (viewButton) {
        viewButton.addEventListener('click', () => {
            const titleNode = document.querySelector('#modal-job-title');
            const metaNode = document.querySelector('#modal-job-meta');
            const descriptionNode = document.querySelector('#modal-job-description');
            const skillsNode = document.querySelector('#modal-job-skills');
            const salaryNode = document.querySelector('#modal-job-salary');

            if (!jobModal || !titleNode || !metaNode || !descriptionNode || !skillsNode || !salaryNode) {
                return;
            }

            titleNode.textContent = card.dataset.title;
            metaNode.textContent = `${card.dataset.employer} - ${card.dataset.date}`;
            descriptionNode.textContent = card.dataset.description;
            skillsNode.textContent = card.dataset.skills;
            salaryNode.textContent = card.dataset.salary;
            toggleModal(jobModal, true);
        });
    }

    if (applyButton) {
        applyButton.addEventListener('click', () => {
            const applyTitle = document.querySelector('#apply-modal-title');
            const applyJobId = document.querySelector('#apply-job-id');

            if (!applyModal || !applyTitle || !applyJobId) {
                return;
            }

            applyTitle.textContent = `Apply for ${card.dataset.title}`;
            applyJobId.value = card.dataset.jobId;
            toggleModal(applyModal, true);
        });
    }
});

document.querySelectorAll('[data-modal-close]').forEach((button) => {
    button.addEventListener('click', () => {
        toggleModal(button.closest('.modal'), false);
    });
});

document.querySelectorAll('.modal').forEach((modal) => {
    modal.addEventListener('click', (event) => {
        if (event.target === modal) {
            toggleModal(modal, false);
        }
    });
});

document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') {
        toggleModal(jobModal, false);
        toggleModal(applyModal, false);
    }
});

if (postJobForm) {
    postJobForm.addEventListener('submit', (event) => {
        const fields = [
            { id: 'title', label: 'Title' },
            { id: 'description', label: 'Description' },
            { id: 'skills', label: 'Skills' },
            { id: 'salary', label: 'Salary' },
        ];

        const invalidField = fields.find(({ id }) => {
            const element = document.getElementById(id);
            return !element || element.value.trim() === '';
        });

        const existingError = postJobForm.querySelector('.form-error');
        if (existingError) {
            existingError.remove();
        }

        if (invalidField) {
            event.preventDefault();
            const error = document.createElement('p');
            error.className = 'form-error';
            error.textContent = `${invalidField.label} is required.`;
            postJobForm.appendChild(error);
            const target = document.getElementById(invalidField.id);
            if (target) {
                target.focus();
            }
        }
    });
}

statusSelects.forEach((select) => {
    select.addEventListener('change', async () => {
        const applicationId = select.dataset.applicationId;
        const status = select.value;
        const previousValue = select.getAttribute('data-current-value') || '';

        select.classList.add('is-saving');

        const formData = new FormData();
        formData.append('application_id', applicationId);
        formData.append('status', status);

        try {
            const updateUrl = select.dataset.updateUrl || `${appBaseUrl}/employer_dashboard.php?action=update_status`;
            const response = await fetch(updateUrl, {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });

            const payload = await response.json();

            if (!response.ok || !payload.success) {
                throw new Error(payload.message || 'Unable to update status.');
            }

            select.setAttribute('data-current-value', status);
            renderStatusFeedback(select, payload.message, false);
        } catch (error) {
            if (previousValue) {
                select.value = previousValue;
            }

            renderStatusFeedback(select, error.message, true);
        } finally {
            select.classList.remove('is-saving');
        }
    });

    select.setAttribute('data-current-value', select.value);
});

function renderStatusFeedback(select, message, isError) {
    const row = select.closest('td');
    if (!row) {
        return;
    }

    const existing = row.querySelector('.status-feedback');
    if (existing) {
        existing.remove();
    }

    const feedback = document.createElement('div');
    feedback.className = 'status-feedback';
    feedback.textContent = message;
    feedback.style.color = isError ? '#991b1b' : '#166534';
    row.appendChild(feedback);

    window.setTimeout(() => {
        feedback.remove();
    }, 2600);
}
