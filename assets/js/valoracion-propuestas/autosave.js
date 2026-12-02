(function (global) {
    'use strict';

    function createDraftStorage() {
        const memory = {};
        function windowNameData() {
            try {
                return JSON.parse(global.name || '{}');
            } catch (error) {
                return {};
            }
        }
        function setWindowNameData(data) {
            try {
                global.name = JSON.stringify(data);
            } catch (error) {
                Object.keys(data).forEach(function (key) { memory[key] = data[key]; });
            }
        }
        return {
            getItem: function (key) {
                try {
                    if (global.localStorage) return global.localStorage.getItem(key);
                } catch (error) {}
                return windowNameData()[key] || memory[key] || null;
            },
            setItem: function (key, value) {
                try {
                    if (global.localStorage) {
                        global.localStorage.setItem(key, value);
                        return;
                    }
                } catch (error) {}
                const data = windowNameData();
                data[key] = value;
                memory[key] = value;
                setWindowNameData(data);
            },
            removeItem: function (key) {
                try {
                    if (global.localStorage) {
                        global.localStorage.removeItem(key);
                        return;
                    }
                } catch (error) {}
                const data = windowNameData();
                delete data[key];
                delete memory[key];
                setWindowNameData(data);
            }
        };
    }

    function create(options) {
        const saveForm = options.saveForm;
        const saveStatus = options.saveStatus;
        const autosaveUrl = options.autosaveUrl || '';
        const analysisKey = options.analysisKey || 'VP';
        const localDraftKey = 'vp-autosave:' + analysisKey;
        const draftStorage = createDraftStorage();
        let currentRevision = Number(options.initialRevision || 0);
        let autosaveTimer = null;
        let autosaveSeq = 0;
        let autosaveInFlight = false;
        let autosaveQueued = false;
        let lastAutosaveBlock = 'formulario';
        let hasUnsavedChanges = false;
        let hasPendingLocalDraft = false;
        let autosaveConflict = false;
        let isSubmittingForm = false;

        global.__vpDraftStorage = draftStorage;

        function setLastAutosaveError(error) {
            if (!saveForm) return;
            saveForm.dataset.lastAutosaveError = String(error && error.message ? error.message : error || '');
        }

        function updateSaveStatus(text, className) {
            if (!saveStatus) return;
            saveStatus.textContent = text;
            saveStatus.classList.remove('dirty', 'saving', 'saved', 'error', 'pending');
            if (className) saveStatus.classList.add(className);
        }

        function csrfValue() {
            return saveForm?.querySelector('[name="csrf_token"], [name="_token"]')?.value || '';
        }

        function clearPendingDraft() {
            draftStorage.removeItem(localDraftKey);
            hasPendingLocalDraft = false;
            if (saveForm) saveForm.dataset.pendingDraft = '0';
        }

        function storePendingDraft(block, showStatus) {
            let draft;
            try {
                draft = options.draftFormData(block, currentRevision);
            } catch (error) {
                setLastAutosaveError(error);
                draft = {
                    payload: {},
                    resultPayload: {
                        autosave_partial: true,
                        draft_error: String(error && error.message ? error.message : error)
                    }
                };
            }
            const pending = {
                revision: currentRevision,
                block: block || 'formulario',
                saved_at: new Date().toISOString(),
                payload: draft.payload,
                result: draft.resultPayload,
                title: options.titleValue ? options.titleValue() : ''
            };
            draftStorage.setItem(localDraftKey, JSON.stringify(pending));
            hasPendingLocalDraft = true;
            if (saveForm) saveForm.dataset.pendingDraft = '1';
            if (showStatus !== false) {
                updateSaveStatus('Pendiente por sincronizar', 'pending');
            }
        }

        function applyPayload(payload) {
            Object.entries(payload || {}).forEach(function ([key, value]) {
                let field = document.querySelector('[data-vp="' + key + '"]');
                if (field) field.value = value;
                field = document.querySelector('[data-vp-text="' + key + '"]');
                if (field) field.value = value;
            });
        }

        function restorePendingDraft() {
            const raw = draftStorage.getItem(localDraftKey);
            if (!raw) return;
            try {
                const pending = JSON.parse(raw);
                if (!pending || typeof pending !== 'object') return;
                applyPayload(pending.payload || {});
                if (pending.title && options.setTitleValue) {
                    options.setTitleValue(pending.title);
                }
                hasPendingLocalDraft = true;
                hasUnsavedChanges = true;
                updateSaveStatus('Pendiente por sincronizar', 'pending');
                setTimeout(function () { scheduleAutosave(pending.block || 'recuperacion'); }, 400);
            } catch (error) {
                draftStorage.removeItem(localDraftKey);
            }
        }

        function scheduleAutosave(block) {
            if (!autosaveUrl || !saveForm) return;
            lastAutosaveBlock = block || 'formulario';
            if (autosaveInFlight) {
                autosaveQueued = true;
                return;
            }
            global.clearTimeout(autosaveTimer);
            autosaveTimer = global.setTimeout(function () {
                autosave(lastAutosaveBlock);
            }, 1000);
        }

        function autosave(block) {
            if (!autosaveUrl || isSubmittingForm) return;
            if (autosaveInFlight) {
                autosaveQueued = true;
                return;
            }
            autosaveInFlight = true;
            const seq = ++autosaveSeq;
            if (saveForm) {
                saveForm.dataset.autosaveRequests = String(Number(saveForm.dataset.autosaveRequests || 0) + 1);
            }
            let draft;
            try {
                draft = options.draftFormData(block, currentRevision);
            } catch (error) {
                autosaveInFlight = false;
                setLastAutosaveError(error);
                storePendingDraft(block);
                return;
            }
            if (saveForm?.dataset.autosaveTestFail === 'network') {
                autosaveInFlight = false;
                storePendingDraft(block);
                return;
            }
            if (saveForm?.dataset.autosaveTestFail === 'server') {
                draft.formData.set('__test_force_fail', '1');
            }

            const controller = typeof global.AbortController === 'function' ? new global.AbortController() : null;
            const timeoutId = controller ? global.setTimeout(function () {
                controller.abort();
            }, Number(options.requestTimeoutMs || 20000)) : null;

            fetch(autosaveUrl, {
                method: 'POST',
                body: draft.formData,
                credentials: 'same-origin',
                silent: true,
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-Silent-Fetch': '1' },
                signal: controller ? controller.signal : undefined
            }).then(function (response) {
                return response.json().then(function (data) {
                    return { response, data };
                });
            }).then(function ({ response, data }) {
                if (seq !== autosaveSeq) return;
                if (!response.ok || !data.ok) {
                    if (data && data.conflict) {
                        currentRevision = Number(data.revision || currentRevision);
                        if (saveForm) saveForm.dataset.currentRevision = String(currentRevision);
                        autosaveConflict = true;
                        hasUnsavedChanges = true;
                        storePendingDraft(block);
                        updateSaveStatus('Conflicto: revisar otra pestana', 'error');
                        return;
                    }
                    throw new Error((data && (data.message || data.detail)) || 'Autosave fallido');
                }
                currentRevision = Number(data.revision || currentRevision);
                if (saveForm) saveForm.dataset.currentRevision = String(currentRevision);
                autosaveConflict = false;
                hasUnsavedChanges = false;
                clearPendingDraft();
                setLastAutosaveError('');
                const savedAt = data.guardado_at || new Date().toLocaleTimeString('es-CO', { hour: '2-digit', minute: '2-digit' });
                updateSaveStatus('Guardado ' + savedAt, 'saved');
                if (options.onSaved) options.onSaved();
            }).catch(function (error) {
                if (seq !== autosaveSeq) return;
                setLastAutosaveError(error);
                storePendingDraft(block);
            }).finally(function () {
                if (timeoutId) global.clearTimeout(timeoutId);
                autosaveInFlight = false;
                if (autosaveQueued && !autosaveConflict) {
                    autosaveQueued = false;
                    global.clearTimeout(autosaveTimer);
                    autosaveTimer = global.setTimeout(function () {
                        autosave(lastAutosaveBlock);
                    }, 250);
                } else {
                    autosaveQueued = false;
                }
            });
        }

        function markUnsavedChanges() {
            if (isSubmittingForm) return;
            hasUnsavedChanges = true;
            autosaveConflict = false;
            storePendingDraft('edicion-local', false);
            updateSaveStatus('Guardando...', 'saving');
            scheduleAutosave('formulario');
        }

        global.addEventListener('online', function () {
            if (hasPendingLocalDraft) {
                updateSaveStatus('Guardando...', 'saving');
                scheduleAutosave('reintento');
            }
        });

        global.setInterval(function () {
            if (hasPendingLocalDraft && navigator.onLine && !autosaveConflict) {
                scheduleAutosave('reintento');
            }
        }, 12000);

        global.addEventListener('beforeunload', function (event) {
            if ((!hasUnsavedChanges && !hasPendingLocalDraft) || isSubmittingForm) return;
            event.preventDefault();
            event.returnValue = '';
        });

        return {
            csrfValue,
            currentRevision: function () { return currentRevision; },
            markUnsavedChanges,
            restorePendingDraft,
            scheduleAutosave,
            setSubmitting: function (value) { isSubmittingForm = Boolean(value); },
            updateSaveStatus
        };
    }

    global.VPValoracionAutosave = { create };
})(window);
