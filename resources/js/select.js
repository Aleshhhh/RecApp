let selectInstanceCounter = 0;

function normalizeSearch(value) {
    return String(value ?? '')
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .toLowerCase()
        .trim();
}

function getOptionText(option) {
    return (option.textContent || option.label || '').replace(/\s+/g, ' ').trim();
}

function isPlaceholderChoice(value, label, required) {
    if (value !== '') {
        return false;
    }

    return required || label.endsWith('…') || label.endsWith('...');
}

export function registerRecAppSelect(Alpine) {
    Alpine.data('recappSelect', ({
        searchMode = 'auto',
        fallbackLabel = 'Seleziona…',
        hasServerError = false,
    } = {}) => ({
        _rsId: `recapp-select-${++selectInstanceCounter}`,
        _rsListId: `recapp-select-list-${selectInstanceCounter}`,
        _rsReady: false,
        _rsOpen: false,
        _rsOptions: [],
        _rsValue: '',
        _rsLabel: fallbackLabel,
        _rsIsPlaceholder: false,
        _rsQuery: '',
        _rsActiveIndex: -1,
        _rsDisabled: false,
        _rsRequired: false,
        _rsInvalid: Boolean(hasServerError),
        _rsAriaLabel: '',
        _rsPlacement: 'bottom',
        _rsListMaxHeight: 256,
        _rsSearchMode: searchMode,
        _rsFallbackLabel: fallbackLabel,
        _rsTypeaheadBuffer: '',
        _rsTypeaheadTimer: null,
        _rsObserver: null,
        _rsStopModelEffect: null,
        _rsSuppressOpenUntil: 0,
        _rsCleanupFns: [],
        _rsOpenCleanupFns: [],

        get _rsShowSearch() {
            if (this._rsSearchMode === 'always') {
                return true;
            }
            if (this._rsSearchMode === 'never') {
                return false;
            }

            return this._rsOptions.length >= 8;
        },

        /** The keyboard stays in the list or in the search box: this tells screen readers which option it is on. */
        get _rsActiveId() {
            return this._rsActiveIndex >= 0 ? `${this._rsListId}-${this._rsActiveIndex}` : null;
        },

        get _rsFilteredOptions() {
            const q = normalizeSearch(this._rsQuery);
            if (q === '') {
                return this._rsOptions;
            }

            return this._rsOptions.filter(
                (opt) => normalizeSearch(opt.label).includes(q) || normalizeSearch(opt.group).includes(q),
            );
        },

        init() {
            const select = this.$refs.rsSelect;
            if (!select) {
                return;
            }

            this._rsSyncFromSelect();
            this._rsReady = true;

            this._rsObserver = new MutationObserver(() => {
                this._rsSyncFromSelect();
                this.$nextTick(() => this._rsSyncFromSelect());
            });
            this._rsObserver.observe(select, {
                childList: true,
                subtree: true,
                characterData: true,
                attributes: true,
                attributeFilter: ['value', 'disabled', 'selected', 'label', 'required', 'aria-label', 'aria-invalid'],
            });

            const onNativeSync = () => {
                if (select.validity.valid && select.getAttribute('aria-invalid') !== 'true') {
                    this._rsInvalid = false;
                }
                this._rsSyncFromSelect();
            };

            const onInvalid = () => {
                this._rsInvalid = true;
            };

            select.addEventListener('change', onNativeSync);
            select.addEventListener('input', onNativeSync);
            select.addEventListener('invalid', onInvalid);
            this._rsCleanupFns.push(() => {
                select.removeEventListener('change', onNativeSync);
                select.removeEventListener('input', onNativeSync);
                select.removeEventListener('invalid', onInvalid);
            });

            const modelAttr = Array.from(select.attributes).find(
                (attr) => attr.name === 'x-model' || attr.name.startsWith('x-model.'),
            );
            if (modelAttr && modelAttr.value.trim() !== '') {
                const expr = modelAttr.value.trim();
                this._rsStopModelEffect = Alpine.effect(() => {
                    Alpine.evaluate(select, expr);
                    this.$nextTick(() => this._rsSyncFromSelect());
                });
            }

            if (select.form) {
                const form = select.form;
                const onReset = () => {
                    window.requestAnimationFrame(() => this._rsSyncFromSelect());
                };
                form.addEventListener('reset', onReset);
                this._rsCleanupFns.push(() => form.removeEventListener('reset', onReset));
            }

            const onOtherOpen = (event) => {
                if (event.detail?.id !== this._rsId && this._rsOpen) {
                    this._rsClose(false);
                }
            };
            window.addEventListener('recapp-select:open', onOtherOpen);
            this._rsCleanupFns.push(() => window.removeEventListener('recapp-select:open', onOtherOpen));

            this.$nextTick(() => this._rsSyncFromSelect());
        },

        destroy() {
            this._rsDetachOpenListeners();
            if (this._rsObserver) {
                this._rsObserver.disconnect();
                this._rsObserver = null;
            }
            if (this._rsStopModelEffect) {
                Alpine.release(this._rsStopModelEffect);
                this._rsStopModelEffect = null;
            }
            if (this._rsTypeaheadTimer) {
                window.clearTimeout(this._rsTypeaheadTimer);
                this._rsTypeaheadTimer = null;
            }
            for (const cleanup of this._rsCleanupFns) {
                cleanup();
            }
            this._rsCleanupFns = [];
        },

        _rsSyncFromSelect() {
            const select = this.$refs.rsSelect;
            if (!select) {
                return;
            }

            const opts = [];
            const rawOptions = Array.from(select.options);
            for (let i = 0; i < rawOptions.length; i += 1) {
                const opt = rawOptions[i];
                const parent = opt.parentElement;
                const isGroup = parent !== null && parent.tagName === 'OPTGROUP';
                opts.push({
                    index: i,
                    value: opt.value,
                    label: getOptionText(opt),
                    disabled: opt.disabled || (isGroup && parent.disabled),
                    group: isGroup ? (parent.label || '') : '',
                });
            }

            this._rsOptions = opts;
            this._rsDisabled = select.disabled;
            this._rsRequired = select.required;
            this._rsAriaLabel = select.getAttribute('aria-label') || '';
            if (select.getAttribute('aria-invalid') === 'true') {
                this._rsInvalid = true;
            }

            const selectedOption = select.selectedIndex >= 0 ? select.options[select.selectedIndex] : null;
            if (selectedOption) {
                this._rsValue = selectedOption.value;
                this._rsLabel = getOptionText(selectedOption);
            } else if (opts.length > 0) {
                this._rsValue = opts[0].value;
                this._rsLabel = opts[0].label;
            } else {
                this._rsValue = '';
                this._rsLabel = this._rsFallbackLabel;
            }

            this._rsIsPlaceholder = isPlaceholderChoice(this._rsValue, this._rsLabel, this._rsRequired);
        },

        _rsToggle() {
            if (this._rsDisabled) {
                return;
            }
            if (this._rsOpen) {
                this._rsClose(true);
            } else {
                this._rsOpenMenu();
            }
        },

        _rsOpenMenu() {
            if (this._rsDisabled || this._rsOpen || window.performance.now() < this._rsSuppressOpenUntil) {
                return;
            }

            this._rsSyncFromSelect();
            window.dispatchEvent(new CustomEvent('recapp-select:open', { detail: { id: this._rsId } }));

            this._rsQuery = '';
            this._rsOpen = true;
            this._rsUpdatePosition();
            this._rsAttachOpenListeners();

            const filtered = this._rsFilteredOptions;
            const selectedIdx = filtered.findIndex((opt) => opt.value === this._rsValue && !opt.disabled);
            this._rsActiveIndex = selectedIdx >= 0 ? selectedIdx : this._rsFindFirstEnabled(filtered);

            this.$nextTick(() => {
                this._rsUpdatePosition();
                this._rsScrollActiveIntoView();
                if (this._rsShowSearch && this.$refs.rsSearch) {
                    this.$refs.rsSearch.focus({ preventScroll: true });
                } else if (this.$refs.rsList) {
                    this.$refs.rsList.focus({ preventScroll: true });
                }
            });
        },

        _rsClose(restoreFocus = false) {
            if (!this._rsOpen) {
                return;
            }

            this._rsOpen = false;
            this._rsQuery = '';
            this._rsDetachOpenListeners();

            if (restoreFocus && this.$refs.rsTrigger) {
                window.requestAnimationFrame(() => {
                    this.$refs.rsTrigger?.focus({ preventScroll: true });
                });
            }
        },

        _rsAttachOpenListeners() {
            this._rsDetachOpenListeners();

            const root = this.$root;
            const onPointerDown = (event) => {
                if (root && event.target instanceof Node && !root.contains(event.target)) {
                    this._rsClose(false);
                }
            };

            const onViewportChange = (event) => {
                if (event?.type === 'scroll' && this.$refs.rsMenu && event.target instanceof Node && this.$refs.rsMenu.contains(event.target)) {
                    return;
                }
                this._rsUpdatePosition(true);
            };

            document.addEventListener('pointerdown', onPointerDown, true);
            window.addEventListener('resize', onViewportChange, { passive: true });
            window.addEventListener('scroll', onViewportChange, { capture: true, passive: true });

            this._rsOpenCleanupFns.push(
                () => document.removeEventListener('pointerdown', onPointerDown, true),
                () => window.removeEventListener('resize', onViewportChange),
                () => window.removeEventListener('scroll', onViewportChange, { capture: true }),
            );
        },

        _rsDetachOpenListeners() {
            for (const cleanup of this._rsOpenCleanupFns) {
                cleanup();
            }
            this._rsOpenCleanupFns = [];
        },

        _rsUpdatePosition(closeIfOffscreen = false) {
            const trigger = this.$refs.rsTrigger;
            const menu = this.$refs.rsMenu;
            const list = this.$refs.rsList;
            if (!trigger || !menu) {
                return;
            }

            const rect = trigger.getBoundingClientRect();
            const vw = window.innerWidth;
            const vh = window.innerHeight;

            if (closeIfOffscreen && (rect.bottom < 0 || rect.top > vh || rect.right < 0 || rect.left > vw)) {
                this._rsClose(false);
                return;
            }

            const gap = 6;
            const pad = 12;
            const spaceBelow = vh - rect.bottom - gap - pad;
            const spaceAbove = rect.top - gap - pad;
            const searchHeight = this._rsShowSearch ? 56 : 0;
            const estimatedListHeight = Math.min(256, Math.max(52, this._rsFilteredOptions.length * 40 + 16));
            const desiredHeight = searchHeight + estimatedListHeight;

            const openAbove = spaceBelow < Math.min(desiredHeight, 220) && spaceAbove > spaceBelow;
            this._rsPlacement = openAbove ? 'top' : 'bottom';
            menu.style.transformOrigin = openAbove ? 'bottom' : 'top';

            const availableHeight = openAbove ? spaceAbove : spaceBelow;
            const listMaxHeight = Math.max(112, Math.min(256, Math.floor(availableHeight - searchHeight - 12)));
            this._rsListMaxHeight = listMaxHeight;

            const maxAllowedWidth = Math.max(180, vw - pad * 2);
            const isCompact = rect.width < 220;
            const menuWidth = isCompact
                ? Math.min(Math.max(rect.width, 240), maxAllowedWidth)
                : Math.min(rect.width, maxAllowedWidth);

            const clampedLeft = Math.max(pad, Math.min(rect.left, vw - pad - menuWidth));

            menu.style.left = `${Math.round(clampedLeft)}px`;
            if (isCompact) {
                menu.style.width = '';
                menu.style.minWidth = `${Math.round(menuWidth)}px`;
                menu.style.maxWidth = `${Math.round(Math.min(maxAllowedWidth, 380))}px`;
            } else {
                menu.style.width = `${Math.round(menuWidth)}px`;
                menu.style.minWidth = '';
                menu.style.maxWidth = '';
            }

            if (openAbove) {
                menu.style.top = '';
                menu.style.bottom = `${Math.round(vh - rect.top + gap)}px`;
            } else {
                menu.style.bottom = '';
                menu.style.top = `${Math.round(rect.bottom + gap)}px`;
            }

            if (list) {
                list.style.maxHeight = `${listMaxHeight}px`;
            }
        },

        _rsSelect(option) {
            if (!option || option.disabled) {
                return;
            }

            const select = this.$refs.rsSelect;
            if (!select) {
                return;
            }

            const changed = select.value !== option.value;
            select.value = option.value;
            this._rsValue = option.value;
            this._rsLabel = option.label;
            this._rsIsPlaceholder = isPlaceholderChoice(this._rsValue, this._rsLabel, this._rsRequired);

            if (select.validity.valid && select.getAttribute('aria-invalid') !== 'true') {
                this._rsInvalid = false;
            }

            if (changed) {
                select.dispatchEvent(new Event('input', { bubbles: true }));
                select.dispatchEvent(new Event('change', { bubbles: true }));
            }

            this._rsClose(true);
        },

        _rsOnSearchInput() {
            const filtered = this._rsFilteredOptions;
            const currentSelected = filtered.findIndex((opt) => opt.value === this._rsValue && !opt.disabled);
            this._rsActiveIndex = this._rsQuery.trim() !== ''
                ? this._rsFindFirstEnabled(filtered)
                : (currentSelected >= 0 ? currentSelected : this._rsFindFirstEnabled(filtered));

            this.$nextTick(() => {
                this._rsUpdatePosition();
                this._rsScrollActiveIntoView();
            });
        },

        _rsClearSearch() {
            this._rsQuery = '';
            this._rsOnSearchInput();
            this.$nextTick(() => {
                this.$refs.rsSearch?.focus({ preventScroll: true });
            });
        },

        _rsFindFirstEnabled(list) {
            return list.findIndex((opt) => !opt.disabled);
        },

        _rsFindLastEnabled(list) {
            for (let i = list.length - 1; i >= 0; i -= 1) {
                if (!list[i].disabled) {
                    return i;
                }
            }
            return -1;
        },

        _rsMoveActive(delta) {
            const list = this._rsFilteredOptions;
            if (list.length === 0) {
                this._rsActiveIndex = -1;
                return;
            }

            let idx = this._rsActiveIndex;
            for (let attempts = 0; attempts < list.length; attempts += 1) {
                idx = (idx + delta + list.length) % list.length;
                if (!list[idx].disabled) {
                    this._rsActiveIndex = idx;
                    this.$nextTick(() => this._rsScrollActiveIntoView());
                    return;
                }
            }
        },

        _rsScrollActiveIntoView() {
            if (this._rsActiveIndex < 0 || !this.$refs.rsList) {
                return;
            }

            const target = this.$refs.rsList.querySelector(`[data-rs-index="${this._rsActiveIndex}"]`);
            if (target && typeof target.scrollIntoView === 'function') {
                target.scrollIntoView({ block: 'nearest' });
            }
        },

        _rsHandleTypeahead(char, selectImmediately = false) {
            if (this._rsTypeaheadTimer) {
                window.clearTimeout(this._rsTypeaheadTimer);
            }
            this._rsTypeaheadBuffer += normalizeSearch(char);
            this._rsTypeaheadTimer = window.setTimeout(() => {
                this._rsTypeaheadBuffer = '';
            }, 650);

            const list = this._rsFilteredOptions;
            const matchIdx = list.findIndex(
                (opt) => !opt.disabled && normalizeSearch(opt.label).startsWith(this._rsTypeaheadBuffer),
            );
            const fallbackIdx = matchIdx >= 0
                ? matchIdx
                : list.findIndex((opt) => !opt.disabled && normalizeSearch(opt.label).includes(this._rsTypeaheadBuffer));

            if (fallbackIdx < 0) {
                return;
            }

            if (selectImmediately) {
                this._rsSelect(list[fallbackIdx]);
            } else {
                this._rsActiveIndex = fallbackIdx;
                this.$nextTick(() => this._rsScrollActiveIntoView());
            }
        },

        _rsTriggerKeydown(event) {
            if (this._rsDisabled) {
                return;
            }

            if (event.key === 'ArrowDown' || event.key === 'ArrowUp' || event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                this._rsOpenMenu();
                return;
            }

            if (event.key.length === 1 && !event.ctrlKey && !event.metaKey && !event.altKey) {
                event.preventDefault();
                this._rsHandleTypeahead(event.key, true);
            }
        },

        _rsMenuKeydown(event) {
            const isSearchTarget = event.target === this.$refs.rsSearch;

            if (event.key === 'ArrowDown') {
                event.preventDefault();
                this._rsMoveActive(1);
                return;
            }

            if (event.key === 'ArrowUp') {
                event.preventDefault();
                this._rsMoveActive(-1);
                return;
            }

            if (event.key === 'Home' && !isSearchTarget) {
                event.preventDefault();
                this._rsActiveIndex = this._rsFindFirstEnabled(this._rsFilteredOptions);
                this.$nextTick(() => this._rsScrollActiveIntoView());
                return;
            }

            if (event.key === 'End' && !isSearchTarget) {
                event.preventDefault();
                this._rsActiveIndex = this._rsFindLastEnabled(this._rsFilteredOptions);
                this.$nextTick(() => this._rsScrollActiveIntoView());
                return;
            }

            if (event.key === 'Enter' || (event.key === ' ' && !isSearchTarget)) {
                event.preventDefault();
                event.stopPropagation();
                this._rsSuppressOpenUntil = window.performance.now() + 150;
                const list = this._rsFilteredOptions;
                if (this._rsActiveIndex >= 0 && list[this._rsActiveIndex]) {
                    this._rsSelect(list[this._rsActiveIndex]);
                }
                return;
            }

            if (event.key === 'Escape') {
                event.preventDefault();
                event.stopPropagation();
                this._rsClose(true);
                return;
            }

            if (event.key === 'Tab') {
                this.$refs.rsTrigger?.focus({ preventScroll: true });
                this._rsClose(false);
                return;
            }

            if (!isSearchTarget && event.key.length === 1 && !event.ctrlKey && !event.metaKey && !event.altKey) {
                event.preventDefault();
                this._rsHandleTypeahead(event.key, false);
            }
        },
    }));
}
