(() => {
    const configElement = document.getElementById('revision-modal-config');
    if (!configElement) {
        return;
    }

    let config = {};
    try {
        config = JSON.parse(configElement.textContent || '{}');
    } catch (error) {
        config = {};
    }

    const currentUserName = String(config.currentUserName || '');
    const currentUserSignature = String(config.currentUserSignature || '');
    const currentUserSignatureUrl = String(config.currentUserSignatureUrl || '');
    const contractDateUpdateUrl = String(config.contractDateUpdateUrl || '');
    const autoOpen = config.autoOpen || null;

    const stageConfig = {
        gh: { dialogId: 'modal-editar-gh', formId: 'form-editar-gh', prefix: 'gh' },
        jefe: { dialogId: 'modal-editar-jefe', formId: 'form-editar-jefe', prefix: 'jefe' },
        sst: { dialogId: 'modal-editar-sst', formId: 'form-editar-sst', prefix: 'sst' },
        gerencia: { dialogId: 'modal-editar-gerencia', formId: 'form-editar-gerencia', prefix: 'gcia' },
    };
    const returnStageLabels = {
        gh: 'Gestión Humana',
        jefe: 'Jefatura',
        sst: 'SST',
        gerencia: 'Gerencia',
        terminado: 'Terminada',
    };
    const stageOrder = ['gh', 'jefe', 'sst', 'gerencia', 'terminado'];

    const openDialog = (dialog) => {
        if (!dialog) {
            return;
        }
        dialog.removeAttribute('data-closing');
        if (!dialog.open) {
            dialog.showModal();
        }
    };

    const parseRecord = (button) => {
        try {
            const parsed = JSON.parse(button.dataset.record || '{}');
            return parsed && typeof parsed === 'object' ? parsed : {};
        } catch (error) {
            return {};
        }
    };

    const setText = (id, value, fallback = '—') => {
        const element = document.getElementById(id);
        if (!element) {
            return;
        }
        const hasValue = value !== null && value !== undefined && String(value).trim() !== '';
        element.textContent = hasValue ? value : fallback;
    };

    const setField = (form, name, value) => {
        const field = form ? form.elements.namedItem(name) : null;
        if (!field || typeof field === 'string') {
            return;
        }
        field.value = value === null || value === undefined ? '' : String(value);
    };

    const setElementValue = (id, value) => {
        const element = document.getElementById(id);
        if (element) {
            element.value = value === null || value === undefined ? '' : String(value);
        }
    };

    const formatDate = (value) => {
        if (!value) {
            return '—';
        }
        const match = String(value).match(/^(\d{4})-(\d{2})-(\d{2})/);
        return match ? `${match[3]}/${match[2]}/${match[1]}` : String(value);
    };

    const formatDateTime = (value) => {
        if (!value) {
            return '—';
        }
        const match = String(value).match(/^(\d{4})-(\d{2})-(\d{2})[ T](\d{2}):(\d{2})/);
        return match ? `${match[3]}/${match[2]}/${match[1]} ${match[4]}:${match[5]}` : formatDate(value);
    };

    const ghCumpleLabel = (value) => {
        const normalized = String(value ?? '').toLowerCase();
        if (normalized === '1' || normalized === 'si' || normalized === 'sí') {
            return 'Sí cumple';
        }
        if (normalized === '0' || normalized === 'no') {
            return 'No cumple';
        }
        return '—';
    };

    const cumpleLabel = (value) => {
        const normalized = String(value ?? '').toLowerCase();
        if (normalized === 'si' || normalized === 'sí' || normalized === '1') {
            return 'Sí cumple';
        }
        if (normalized === 'no' || normalized === '0') {
            return 'No cumple';
        }
        return '—';
    };

    const ghCumpleValue = (value) => {
        const normalized = String(value ?? '').toLowerCase();
        if (normalized === '1' || normalized === 'si' || normalized === 'sí') {
            return '1';
        }
        if (normalized === '0' || normalized === 'no') {
            return '0';
        }
        return '';
    };

    const siNoValue = (value, lowercase = false) => {
        const normalized = String(value ?? '').toLowerCase();
        if (normalized === 'si' || normalized === 'sí' || normalized === '1') {
            return lowercase ? 'si' : 'Si';
        }
        if (normalized === 'no' || normalized === '0') {
            return lowercase ? 'no' : 'No';
        }
        return '';
    };

    const setSignature = (imageId, emptyId, url) => {
        const image = document.getElementById(imageId);
        const empty = document.getElementById(emptyId);

        if (image) {
            if (url) {
                image.src = url;
                image.hidden = false;
            } else {
                image.removeAttribute('src');
                image.hidden = true;
            }
        }

        if (empty) {
            empty.hidden = Boolean(url);
        }
    };

    const applyLinks = (root, links) => {
        if (!root) {
            return;
        }
        root.querySelectorAll('[data-historial-link]').forEach((link) => {
            const url = links ? links[link.dataset.historialLink] : null;
            if (url) {
                link.href = url;
                link.hidden = false;
            } else {
                link.removeAttribute('href');
                link.hidden = true;
            }
        });
    };

    const setStagePill = (id, data) => {
        const pill = document.getElementById(id);
        if (!pill) {
            return;
        }
        pill.className = 'table-pill';
        if (data.etapa_class) {
            pill.classList.add(data.etapa_class);
        }
        pill.textContent = data.etapa_label || '—';
    };

    const fillGhSummary = (prefix, data) => {
        const id = (suffix) => `${prefix}-edit-gh-${suffix}`;
        setText(id('cumple'), ghCumpleLabel(data.gh_cumple));
        setText(id('diligenciado'), data.gh_diligenciado_por);
        setText(id('fecha'), formatDate(data.gh_fecha));
        setText(id('observaciones'), data.observaciones_gh);
        setText(id('faltas'), data.faltas_disciplinarias ?? 0);
        setText(id('llamados'), data.llamados_atencion ?? 0);
        setText(id('sanciones'), data.sanciones ?? 0);
        setText(id('inasistencias'), data.inasistencias ?? 0);
        setText(id('suspenciones'), data.suspenciones ?? 0);
        setSignature(id('firma'), id('firma-empty'), data.gh_firma_url);
    };

    const fillJefeSummary = (prefix, data) => {
        const id = (suffix) => `${prefix}-edit-jefe-${suffix}`;
        setText(id('labor'), data.labor_actual);
        setText(id('labores'), data.labores_desempenadas);
        setText(id('calidad'), data.calidad_labor);
        setText(id('cumplimiento'), data.cumplimiento);
        setText(id('productividad'), data.productividad);
        setText(id('relaciones'), data.relaciones);
        setText(id('otras'), data.otras);
        setText(id('cumple'), cumpleLabel(data.jefe_cumple));
        setText(id('diligenciado'), data.jefe_diligenciado_por);
        setText(id('fecha'), formatDate(data.jefe_fecha));
        setSignature(id('firma'), id('firma-empty'), data.jefe_firma_url);
    };

    const fillSstSummary = (prefix, data) => {
        const id = (suffix) => `${prefix}-edit-sst-${suffix}`;
        setText(id('cumplimiento'), data.cumplimiento_sgsst);
        setText(id('habitos'), data.habitos_comportamientos);
        setText(id('mensaje'), data.mensaje_gerencia);
        setText(id('cumple'), cumpleLabel(data.sst_cumple));
        setText(id('diligenciado'), data.sst_diligenciado_por);
        setText(id('fecha'), formatDate(data.sst_fecha));
        setSignature(id('firma'), id('firma-empty'), data.sst_firma_url);
    };

    const fillView = (data) => {
        if (!data) {
            return;
        }

        const subtitleParts = [];
        if (data.cedula) {
            subtitleParts.push(`C.C. ${data.cedula}`);
        }
        if (data.cargo) {
            subtitleParts.push(data.cargo);
        }

        setText('view-revision-avatar', data.initials, 'R');
        setText('view-revision-name', data.nombre_trabajador);
        setText('view-revision-subtitle', subtitleParts.join(' · '));
        setStagePill('view-revision-stage', data);

        setText('view-revision-cedula', data.cedula);
        setText('view-revision-cargo', data.cargo);
        setText('view-revision-fecha-solicitud', formatDate(data.fecha_solicitud));
        setText('view-revision-fecha-ingreso', formatDate(data.fecha_ingreso));
        setText('view-revision-fecha-terminacion', formatDate(data.fecha_terminacion));
        setText('view-revision-prorrogas', data.prorrogas);
        setText('view-revision-fecha-vencimiento', formatDate(data.fecha_vencimiento));
        setText('view-revision-gh-responsable', data.responsable_gh);
        setText('view-revision-jefe-responsable', data.jefe_responsable);

        setText('view-revision-faltas', data.faltas_disciplinarias ?? 0);
        setText('view-revision-llamados', data.llamados_atencion ?? 0);
        setText('view-revision-sanciones', data.sanciones ?? 0);
        setText('view-revision-inasistencias', data.inasistencias ?? 0);
        setText('view-revision-suspenciones', data.suspenciones ?? 0);

        setText('view-revision-gh-cumple', ghCumpleLabel(data.gh_cumple));
        setText('view-revision-gh-diligenciado', data.gh_diligenciado_por);
        setText('view-revision-gh-fecha', formatDate(data.gh_fecha));
        setText('view-revision-gh-observaciones', data.observaciones_gh);
        setSignature('view-revision-gh-firma', 'view-revision-gh-firma-empty', data.gh_firma_url);

        setText('view-revision-jefe-labor', data.labor_actual);
        setText('view-revision-jefe-labores', data.labores_desempenadas);
        setText('view-revision-jefe-calidad', data.calidad_labor);
        setText('view-revision-jefe-cumplimiento', data.cumplimiento);
        setText('view-revision-jefe-productividad', data.productividad);
        setText('view-revision-jefe-relaciones', data.relaciones);
        setText('view-revision-jefe-otras', data.otras);
        setText('view-revision-jefe-cumple', cumpleLabel(data.jefe_cumple));
        setText('view-revision-jefe-diligenciado', data.jefe_diligenciado_por);
        setText('view-revision-jefe-fecha', formatDate(data.jefe_fecha));
        setSignature('view-revision-jefe-firma', 'view-revision-jefe-firma-empty', data.jefe_firma_url);

        setText('view-revision-sst-cumplimiento', data.cumplimiento_sgsst);
        setText('view-revision-sst-habitos', data.habitos_comportamientos);
        setText('view-revision-sst-mensaje', data.mensaje_gerencia);
        setText('view-revision-sst-cumple', cumpleLabel(data.sst_cumple));
        setText('view-revision-sst-diligenciado', data.sst_diligenciado_por);
        setText('view-revision-sst-fecha', formatDate(data.sst_fecha));
        setSignature('view-revision-sst-firma', 'view-revision-sst-firma-empty', data.sst_firma_url);

        setText('view-revision-gerencia-fecha', formatDate(data.fecha_gerencia));
        setText('view-revision-gerencia-cumple', data.gerencia_cumple_label);
        setText('view-revision-gerencia-autorizado', data.autorizado_por);
        setText('view-revision-gerencia-fecha-aprobacion', formatDate(data.fecha_aprobacion));
        setText('view-revision-gerencia-observaciones', data.observaciones_gerencia);
        setSignature('view-revision-gerencia-firma', 'view-revision-gerencia-firma-empty', data.firma_autorizado_url);

        setText('view-revision-creado', formatDateTime(data.created_at));
        setText('view-revision-actualizado', formatDateTime(data.updated_at));

        const otrosi = data.otrosi || null;
        const otrosiCard = document.getElementById('view-revision-otrosi-card');
        const otrosiFooterLink = document.getElementById('view-revision-otrosi');
        const otrosiPdfLink = document.getElementById('view-revision-otrosi-pdf');
        const otrosiCardLink = document.getElementById('view-revision-otrosi-card-link');
        const generateOtrosiButton = document.getElementById('view-revision-generate-otrosi');

        if (otrosiCard) {
            otrosiCard.hidden = !otrosi;
        }
        setText('view-revision-otrosi-id', otrosi?.id);
        setText('view-revision-otrosi-periodo', otrosi?.periodo);
        setText(
            'view-revision-otrosi-prorroga',
            otrosi?.numero_prorrogas ? `#${otrosi.numero_prorrogas}` : null
        );
        setText('view-revision-otrosi-fecha', formatDate(otrosi?.fecha_renovacion));

        [otrosiFooterLink, otrosiCardLink].forEach((button) => {
            if (!button) {
                return;
            }
            button.hidden = !otrosi;
        });

        if (otrosiPdfLink) {
            if (otrosi?.pdf_url) {
                otrosiPdfLink.href = otrosi.pdf_url;
                otrosiPdfLink.hidden = false;
            } else {
                otrosiPdfLink.removeAttribute('href');
                otrosiPdfLink.hidden = true;
            }
        }

        if (generateOtrosiButton) {
            generateOtrosiButton.hidden = !data.can_generate_otrosi;
        }

        applyLinks(document.getElementById('modal-ver-revision'), data.links || {});

        const printLink = document.getElementById('view-revision-print');
        if (printLink) {
            if (data.links && data.links.print) {
                printLink.href = data.links.print;
                printLink.hidden = false;
            } else {
                printLink.removeAttribute('href');
                printLink.hidden = true;
            }
        }
    };

    const fillOtrosi = (data) => {
        const defaults = data?.otrosi_defaults;
        const dialog = document.getElementById('modal-generar-otrosi');
        const form = document.getElementById('form-generar-otrosi');

        if (!defaults || !dialog || !form) {
            return;
        }

        dialog.querySelectorAll('.corp-dialog-server-errors').forEach((element) => {
            element.hidden = true;
        });

        setField(form, 'revision_desempeno_id', defaults.revision_desempeno_id);
        setField(form, 'empleado_id', defaults.empleado_id);
        setField(form, 'periodo', defaults.periodo);
        setField(form, 'fecha_renovacion', defaults.fecha_renovacion);
        setField(form, 'numero_prorrogas', defaults.numero_prorrogas);
        setElementValue('generar-otrosi-empleado', defaults.empleado_nombre);
        setElementValue('generar-otrosi-documento', defaults.empleado_documento);

        setText(
            'generar-otrosi-revision',
            `Este documento quedará vinculado a la revisión #${defaults.revision_desempeno_id || '—'}.`,
            'Este documento quedará vinculado a la revisión seleccionada.'
        );

        openDialog(dialog);
        document.getElementById('generar-otrosi-periodo')?.focus();
    };

    const fillOtrosiView = (otrosi) => {
        const dialog = document.getElementById('modal-ver-otrosi');
        if (!dialog || !otrosi) {
            return;
        }

        setText('view-otrosi-avatar', otrosi.initials, 'O');
        setText('view-otrosi-empleado', otrosi.empleado_nombre);
        setText(
            'view-otrosi-subtitle',
            otrosi.codigo_trabajador ? `Documento ${otrosi.codigo_trabajador}` : '—'
        );
        setText('view-otrosi-documento', otrosi.codigo_trabajador);
        setText('view-otrosi-periodo', otrosi.periodo);
        setText(
            'view-otrosi-prorroga',
            otrosi.numero_prorrogas ? `#${otrosi.numero_prorrogas}` : null
        );
        setText('view-otrosi-renovacion', formatDate(otrosi.fecha_renovacion));
        setText('view-otrosi-registrado', formatDateTime(otrosi.created_at));

        const revisionRow = document.getElementById('view-otrosi-revision-row');
        if (revisionRow) {
            revisionRow.hidden = true;
        }

        const pdfLink = document.getElementById('view-otrosi-pdf-link');
        if (pdfLink) {
            pdfLink.href = otrosi.pdf_url || '#';
            pdfLink.hidden = !otrosi.pdf_url;
        }

        openDialog(dialog);
    };

    const fillReturnStage = (data) => {
        const dialog = document.getElementById('modal-devolver-revision');
        const form = document.getElementById('form-devolver-revision');
        const select = document.getElementById('devolver-revision-etapa');
        const currentIndex = stageOrder.indexOf(data?.etapa);

        if (!dialog || !form || !select || !data?.return_url || currentIndex <= 0) {
            return;
        }

        form.action = data.return_url;
        setField(form, 'revision_id', data.id);
        setText(
            'devolver-revision-resumen',
            `Revisión #${data.id || '—'} · ${data.nombre_trabajador || 'Empleado sin nombre'}`
        );
        setText(
            'devolver-revision-etapa-actual',
            `Etapa actual: ${returnStageLabels[data.etapa] || data.etapa}`
        );

        select.replaceChildren();
        stageOrder.slice(0, currentIndex).forEach((stage) => {
            const option = document.createElement('option');
            option.value = stage;
            option.textContent = returnStageLabels[stage] || stage;
            select.appendChild(option);
        });
        select.value = stageOrder[currentIndex - 1];

        openDialog(dialog);
        select.focus();
    };

    const fillChiefCorrection = (data) => {
        const dialog = document.getElementById('modal-corregir-jefe');
        const form = document.getElementById('form-corregir-jefe');
        const select = document.getElementById('corregir-jefe-nuevo');
        if (!dialog || !form || !select || !data?.id || !data?.can_correct_responsables) {
            return;
        }

        form.action = (form.dataset.actionTemplate || '').replace('__ID__', data.id);
        setField(form, '_correction_revision_id', data.id);
        setField(form, 'asignado_gh', data.asignado_gh);
        setField(form, 'jefe_responsable', data.jefe);
        setField(form, 'asignado_sst', data.asignado_sst);
        setText(
            'corregir-jefe-resumen',
            `Revisión #${data.id} · ${data.nombre_trabajador || 'Empleado sin nombre'}`
        );
        setElementValue('corregir-gh-actual', data.responsable_gh);
        setElementValue('corregir-jefe-actual', data.jefe_responsable);
        setElementValue('corregir-sst-actual', data.responsable_sst);
        setElementValue('corregir-jefe-motivo', '');

        const editable = data.editable_responsables || {};
        [
            ['asignado_gh', Boolean(editable.gh)],
            ['jefe_responsable', Boolean(editable.jefe)],
            ['asignado_sst', Boolean(editable.sst)],
        ].forEach(([name, isEditable]) => {
            const field = form.elements.namedItem(name);
            if (field && typeof field !== 'string') {
                field.disabled = !isEditable;
            }
        });

        openDialog(dialog);
        form.querySelector('select:not(:disabled)')?.focus();
    };

    const applyOldValues = (form, oldValues) => {
        if (!form || !oldValues) {
            return;
        }

        Object.entries(oldValues).forEach(([name, value]) => {
            if (['_token', '_method'].includes(name)) {
                return;
            }

            const field = form.elements.namedItem(name);
            if (!field || typeof field === 'string' || field.type === 'file') {
                return;
            }

            if (field.type === 'checkbox') {
                field.checked = Boolean(value);
                return;
            }

            field.value = value === null || value === undefined ? '' : String(value);
        });
    };

    const refreshGhCounters = (data) => {
        if (!data.cedula) {
            return;
        }

        const cedula = encodeURIComponent(data.cedula);
        const form = document.getElementById('form-editar-gh');
        const dialog = document.getElementById('modal-editar-gh');
        if (!form || !dialog) {
            return;
        }

        const endpoints = [
            ['faltas', 'faltas_disciplinarias', `/buscar-faltas/${cedula}`],
            ['llamados', 'llamados_atencion', `/buscar-llamados/${cedula}`],
            ['inasistencias', 'inasistencias', `/revision/inasistencias/${cedula}`],
            ['sanciones', 'sanciones', `/revision/sansiones/${cedula}`],
            ['suspenciones', 'suspenciones', `/revision/suspenciones/${cedula}`],
        ];

        endpoints.forEach(([key, fieldName, url]) => {
            fetch(url, { headers: { Accept: 'application/json' } })
                .then((response) => (response.ok ? response.json() : null))
                .then((responseData) => {
                    if (!responseData || !['found', 'not_found'].includes(responseData.status)) {
                        return;
                    }

                    const field = form.elements.namedItem(fieldName);
                    if (field && typeof field !== 'string') {
                        field.value = responseData.status === 'found' ? responseData.total : 0;
                    }

                    const link = dialog.querySelector(`[data-historial-link="${key}"]`);
                    if (!link) {
                        return;
                    }

                    if (responseData.status === 'found' && responseData.detalle_url) {
                        link.href = responseData.detalle_url;
                        link.hidden = false;
                    } else {
                        link.removeAttribute('href');
                        link.hidden = true;
                    }
                })
                .catch(() => {});
        });
    };

    const today = () => {
        const now = new Date();
        const month = String(now.getMonth() + 1).padStart(2, '0');
        const day = String(now.getDate()).padStart(2, '0');
        return `${now.getFullYear()}-${month}-${day}`;
    };

    const fillEdit = (stage, data, options = {}) => {
        const stageInfo = stageConfig[stage];
        if (!stageInfo || !data) {
            return;
        }

        const dialog = document.getElementById(stageInfo.dialogId);
        const form = document.getElementById(stageInfo.formId);
        if (!dialog || !form) {
            return;
        }

        const prefix = stageInfo.prefix;

        form.action = (form.dataset.actionTemplate || '').replace('__ID__', data.id || '');
        setField(form, '_revision_id', data.id || '');
        setField(form, '_modal_stage', stage);

        if (!options.preserveErrors) {
            dialog.querySelectorAll('.corp-dialog-server-errors').forEach((element) => {
                element.hidden = true;
            });
        }
        dialog.querySelectorAll('input[type="file"]').forEach((input) => {
            input.value = '';
        });

        setText(`${prefix}-edit-avatar`, data.initials, 'R');
        setText(`${prefix}-edit-name`, data.nombre_trabajador);
        setText(
            `${prefix}-edit-subtitle`,
            [data.cedula ? `C.C. ${data.cedula}` : '', data.cargo || ''].filter(Boolean).join(' · ')
        );
        setText(`${prefix}-edit-cargo`, data.cargo);
        setText(`${prefix}-edit-fecha-solicitud`, formatDate(data.fecha_solicitud));
        setText(`${prefix}-edit-fecha-ingreso`, formatDate(data.fecha_ingreso));
        setText(`${prefix}-edit-fecha-terminacion`, formatDate(data.fecha_terminacion));
        setText(`${prefix}-edit-responsable`, {
            gh: data.responsable_gh,
            jefe: data.jefe_responsable,
            sst: data.responsable_sst,
            gerencia: data.responsable_gerencia,
        }[stage] || data.responsable);

        if (stage === 'gh') {
            setField(form, 'faltas_disciplinarias', data.faltas_disciplinarias ?? 0);
            setField(form, 'llamados_atencion', data.llamados_atencion ?? 0);
            setField(form, 'sanciones', data.sanciones ?? 0);
            setField(form, 'inasistencias', data.inasistencias ?? 0);
            setField(form, 'suspenciones', data.suspenciones ?? 0);
            setField(form, 'gh_cumple', ghCumpleValue(data.gh_cumple));
            setField(form, 'observaciones_gh', data.observaciones_gh);
            setField(form, 'gh_fecha', data.gh_fecha || today());
            setField(form, 'gh_diligenciado_por', currentUserName);
            setField(form, 'gh_firma_actual', data.gh_firma || currentUserSignature);
            setSignature(
                'gh-edit-firma-img',
                'gh-edit-firma-empty',
                data.gh_firma_url || currentUserSignatureUrl
            );
            const gestacionAlert = document.getElementById('gh-edit-gestacion-alert');
            const gestacionDetail = document.getElementById('gh-edit-gestacion-detail');
            if (gestacionAlert) {
                gestacionAlert.hidden = !data.gestacion;
            }
            if (gestacionDetail) {
                gestacionDetail.textContent = data.gestacion
                    ? `Beneficiaria: ${data.gestacion.nombre_esposa || '—'} · Soporte: ${data.gestacion.fecha_documento || '—'}`
                    : '—';
            }
            refreshGhCounters(data);
        }

        if (stage === 'jefe') {
            setField(form, 'labor_actual', data.labor_actual);
            setField(form, 'labores_desempenadas', data.labores_desempenadas);
            setField(form, 'calidad_labor', data.calidad_labor);
            setField(form, 'cumplimiento', data.cumplimiento);
            setField(form, 'productividad', data.productividad);
            setField(form, 'relaciones', data.relaciones);
            setField(form, 'otras', data.otras);
            setField(form, 'jefe_cumple', siNoValue(data.jefe_cumple));
            setField(form, 'jefe_fecha', data.jefe_fecha || today());
            setField(form, 'jefe_diligenciado_por', currentUserName);
            setField(form, 'jefe_inmediato', data.jefe_inmediato || currentUserName);
            setField(form, 'jefe_firma_actual', data.jefe_firma || currentUserSignature);
            setSignature(
                'jefe-edit-firma-img',
                'jefe-edit-firma-empty',
                data.jefe_firma_url || currentUserSignatureUrl
            );

            fillGhSummary('jefe', data);

            const asignadoSst = document.getElementById('jefe-edit-asignado-sst');

            if (asignadoSst) {
                asignadoSst.value = String(data.asignado_sst || '');
            }
        }

        if (stage === 'sst') {
            setField(form, 'cumplimiento_sgsst', data.cumplimiento_sgsst);
            setField(form, 'habitos_comportamientos', data.habitos_comportamientos);
            setField(form, 'mensaje_gerencia', data.mensaje_gerencia);
            setField(form, 'sst_cumple', siNoValue(data.sst_cumple));
            setField(form, 'sst_fecha', data.sst_fecha || today());
            setField(form, 'sst_diligenciado_por', currentUserName);
            setField(form, 'sst_firma_actual', data.sst_firma || currentUserSignature);
            setSignature(
                'sst-edit-firma-img',
                'sst-edit-firma-empty',
                data.sst_firma_url || currentUserSignatureUrl
            );

            fillGhSummary('sst', data);
            fillJefeSummary('sst', data);
        }

        if (stage === 'gerencia') {
            setField(form, 'fecha_gerencia', data.fecha_gerencia || today());
            setField(form, 'gerencia_cumple', siNoValue(data.gerencia_cumple, true));
            setField(form, 'observaciones_gerencia', data.observaciones_gerencia);
            setField(form, 'autorizado_por', currentUserName);
            setField(form, 'fecha_aprobacion', data.fecha_aprobacion || today());
            setText('gcia-edit-elaborado', data.gh_diligenciado_por);
            setSignature(
                'gcia-edit-firma-img',
                'gcia-edit-firma-empty',
                data.firma_autorizado_url || currentUserSignatureUrl
            );

            fillGhSummary('gcia', data);
            fillJefeSummary('gcia', data);
            fillSstSummary('gcia', data);
        }

        applyLinks(dialog, data.links || {});
        openDialog(dialog);

        const firstField = dialog.querySelector(
            'textarea:not([readonly]), select:not([disabled]), input:not([type="hidden"]):not([readonly]):not([type="file"])'
        );
        firstField?.focus();
    };

    const viewDialog = document.getElementById('modal-ver-revision');
    const viewEditButton = document.getElementById('view-revision-edit');
    let currentViewRecord = null;
    let currentEditStage = '';
    const resetContractDateEditors = () => {
        viewDialog?.querySelectorAll('[data-contract-date-editor]').forEach((form) => {
            form.hidden = true;
            form.querySelector('.contract-date-error').textContent = '';
        });
        viewDialog?.querySelectorAll('[data-contract-date-feedback]').forEach((feedback) => {
            feedback.hidden = true;
            feedback.textContent = '';
        });
    };

    document.addEventListener('click', (event) => {
        const editContractDate = event.target.closest('[data-edit-contract-date]');
        if (editContractDate && currentViewRecord) {
            const field = editContractDate.dataset.editContractDate;
            const editor = viewDialog?.querySelector(`[data-contract-date-editor="${field}"]`);
            const input = editor?.querySelector('[data-contract-date-input]');

            resetContractDateEditors();

            if (editor && input) {
                input.value = currentViewRecord[field] || '';
                editor.hidden = false;
                input.focus();
            }
            return;
        }

        const cancelContractDate = event.target.closest('[data-cancel-contract-date]');
        if (cancelContractDate) {
            const editor = cancelContractDate.closest('[data-contract-date-editor]');
            if (editor) {
                editor.hidden = true;
                editor.querySelector('.contract-date-error').textContent = '';
            }
            return;
        }

        const viewOtrosiButton = event.target.closest('[data-view-revision-otrosi]');
        if (viewOtrosiButton) {
            const record = parseRecord(viewOtrosiButton);
            fillOtrosiView(record.otrosi);
            return;
        }

        const viewOtrosiFromRevision = event.target.closest('[data-view-otrosi-from-revision]');
        if (viewOtrosiFromRevision && currentViewRecord?.otrosi) {
            fillOtrosiView(currentViewRecord.otrosi);
            return;
        }

        const createOtrosiButton = event.target.closest('[data-create-otrosi]');
        if (createOtrosiButton) {
            fillOtrosi(parseRecord(createOtrosiButton));
            return;
        }

        const returnButton = event.target.closest('[data-return-revision]');
        if (returnButton) {
            fillReturnStage(parseRecord(returnButton));
            return;
        }

        const correctAssignmentsButton = event.target.closest('[data-correct-assignments]');
        if (correctAssignmentsButton) {
            fillChiefCorrection(parseRecord(correctAssignmentsButton));
            return;
        }

        const viewButton = event.target.closest('[data-view-revision]');
        if (viewButton) {
            resetContractDateEditors();
            currentViewRecord = parseRecord(viewButton);
            currentEditStage = viewButton.dataset.editStage || '';
            fillView(currentViewRecord);
            if (viewEditButton) {
                viewEditButton.hidden = !currentEditStage;
            }
            openDialog(viewDialog);
            return;
        }

        const editFromView = event.target.closest('[data-view-edit-revision]');
        if (editFromView && currentViewRecord && currentEditStage) {
            viewDialog?.close();
            fillEdit(currentEditStage, currentViewRecord);
            return;
        }

        const createOtrosiFromView = event.target.closest('[data-create-otrosi-from-view]');
        if (createOtrosiFromView && currentViewRecord?.can_generate_otrosi) {
            viewDialog?.close();
            fillOtrosi(currentViewRecord);
            return;
        }

        const editButton = event.target.closest('[data-edit-revision]');
        if (editButton) {
            fillEdit(editButton.dataset.stage || '', parseRecord(editButton));
        }
    });

    document.addEventListener('submit', async (event) => {
        const editor = event.target.closest('[data-contract-date-editor]');
        if (!editor) {
            return;
        }

        event.preventDefault();
        const field = editor.dataset.contractDateEditor;
        const record = currentViewRecord;
        const input = editor.querySelector('[data-contract-date-input]');
        const error = editor.querySelector('.contract-date-error');
        const saveButton = editor.querySelector('button[type="submit"]');
        const feedback = editor.parentElement.querySelector('[data-contract-date-feedback]');
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;

        if (!record || !contractDateUpdateUrl || !csrfToken || !input?.value) {
            error.textContent = 'No fue posible preparar la actualización de la fecha.';
            return;
        }

        error.textContent = '';
        if (feedback) {
            feedback.hidden = true;
            feedback.textContent = '';
        }
        saveButton.disabled = true;

        try {
            const response = await fetch(
                contractDateUpdateUrl.replace('__REVISION__', encodeURIComponent(record.id)),
                {
                    method: 'PATCH',
                    headers: {
                        Accept: 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    body: JSON.stringify({ field, date: input.value }),
                }
            );
            const result = await response.json();

            if (!response.ok) {
                error.textContent = result.errors?.date?.[0]
                    || result.errors?.field?.[0]
                    || result.message
                    || 'No fue posible guardar la fecha.';
                return;
            }

            record.fecha_ingreso = result.fecha_ingreso;
            record.fecha_terminacion = result.fecha_terminacion;
            record.fecha_vencimiento = result.fecha_vencimiento;
            document.querySelectorAll('[data-view-revision][data-record]').forEach((button) => {
                const buttonRecord = parseRecord(button);
                if (String(buttonRecord.cedula) === String(record.cedula)) {
                    button.dataset.record = JSON.stringify({
                        ...buttonRecord,
                        fecha_ingreso: result.fecha_ingreso,
                        fecha_terminacion: result.fecha_terminacion,
                        fecha_vencimiento: result.fecha_vencimiento,
                    });
                }
            });

            if (currentViewRecord === record) {
                setText('view-revision-fecha-ingreso', formatDate(result.fecha_ingreso));
                setText('view-revision-fecha-terminacion', formatDate(result.fecha_terminacion));
                setText('view-revision-fecha-vencimiento', formatDate(result.fecha_vencimiento));

                editor.hidden = true;
                if (feedback) {
                    feedback.textContent = 'Fecha actualizada.';
                    feedback.hidden = false;
                }
            }
        } catch {
            error.textContent = 'No fue posible guardar la fecha. Intenta nuevamente.';
        } finally {
            saveButton.disabled = false;
        }
    });

    document.addEventListener('change', (event) => {
        const input = event.target.closest('[data-signature-input]');
        if (!input) {
            return;
        }

        const file = input.files && input.files[0];
        if (!file) {
            return;
        }

        const image = document.getElementById(input.dataset.previewTarget || '');
        const empty = document.getElementById(input.dataset.emptyTarget || '');
        if (image) {
            image.src = URL.createObjectURL(file);
            image.hidden = false;
        }
        if (empty) {
            empty.hidden = true;
        }
    });

    const createForm = document.getElementById('form-crear-revision');
    const createCedula = document.getElementById('create-revision-cedula');
    const currentYear = new Date().getFullYear();
    const configureContractDate = (field, hint, value) => {
        if (!field) {
            return;
        }

        const normalizedValue = String(value || '').slice(0, 10);
        const match = normalizedValue.match(/^(\d{4})-/);
        const editable = Boolean(match && Number(match[1]) !== currentYear);

        field.value = normalizedValue;
        field.readOnly = !editable;
        if (hint) {
            hint.hidden = !editable;
        }
    };
    const createIngreso = document.getElementById('create-revision-fecha-ingreso');
    const createTerminacion = document.getElementById('create-revision-fecha-terminacion');
    const createIngresoHint = document.getElementById('create-revision-fecha-ingreso-hint');
    const createTerminacionHint = document.getElementById('create-revision-fecha-terminacion-hint');
    const createGestacionAlert = document.getElementById('create-revision-gestacion-alert');
    const createGestacionDetail = document.getElementById('create-revision-gestacion-detail');

    configureContractDate(createIngreso, createIngresoHint, createIngreso?.value);
    configureContractDate(createTerminacion, createTerminacionHint, createTerminacion?.value);

    createCedula?.addEventListener('change', function () {
        const documento = this.value.trim();
        if (!documento) {
            return;
        }

        const nameField = document.getElementById('create-revision-nombre');
        const cargoField = document.getElementById('create-revision-cargo');
        const ingresoField = document.getElementById('create-revision-fecha-ingreso');
        const terminacionField = document.getElementById('create-revision-fecha-terminacion');
        const prorrogasField = document.getElementById('create-revision-prorrogas');
        const vencimientoField = document.getElementById('create-revision-fecha-vencimiento');
        const prorrogasLink = document.getElementById('create-revision-ver-prorrogas');

        fetch(`/buscar-empleado/${encodeURIComponent(documento)}`, { headers: { Accept: 'application/json' } })
            .then((response) => response.json())
            .then((data) => {
                if (data.status !== 'found') {
                    if (nameField) nameField.value = '';
                    if (cargoField) cargoField.value = '';
                    configureContractDate(ingresoField, createIngresoHint, '');
                    configureContractDate(terminacionField, createTerminacionHint, '');
                    if (createGestacionAlert) createGestacionAlert.hidden = true;
                    alert('El usuario no existe. Por favor crea primero el empleado.');
                    return;
                }

                if (createCedula) createCedula.value = data.empleado.codigo ?? documento;
                if (nameField) nameField.value = data.empleado.nombre ?? '';
                if (cargoField) cargoField.value = data.empleado.labor ?? '';
                configureContractDate(
                    ingresoField,
                    createIngresoHint,
                    data.empleado.fecha_ingreso
                );
                configureContractDate(
                    terminacionField,
                    createTerminacionHint,
                    data.empleado.fecha_terminacion
                );
                if (createGestacionAlert) {
                    createGestacionAlert.hidden = !data.gestacion;
                }
                if (createGestacionDetail) {
                    createGestacionDetail.textContent = data.gestacion
                        ? `Beneficiaria: ${data.gestacion.nombre_esposa || '—'} · Soporte: ${formatDate(data.gestacion.fecha_documento)}`
                        : '—';
                }
            })
            .catch(() => {});

        fetch(`/buscar-prorrogas/${encodeURIComponent(documento)}`, { headers: { Accept: 'application/json' } })
            .then((response) => response.json())
            .then((data) => {
                if (data.status === 'found') {
                    if (prorrogasField) prorrogasField.value = data.total ?? '';
                    if (vencimientoField) vencimientoField.value = data.ultima_fecha ?? '';
                    if (prorrogasLink && data.detalle_url) {
                        prorrogasLink.href = data.detalle_url;
                        prorrogasLink.hidden = false;
                    }
                } else {
                    if (prorrogasField) prorrogasField.value = 0;
                    if (vencimientoField) vencimientoField.value = '';
                    if (prorrogasLink) {
                        prorrogasLink.removeAttribute('href');
                        prorrogasLink.hidden = true;
                    }
                }
            })
            .catch(() => {});
    });

    if (createForm) {
        createForm.addEventListener('reset', () => {
            const prorrogasLink = document.getElementById('create-revision-ver-prorrogas');
            if (prorrogasLink) {
                prorrogasLink.removeAttribute('href');
                prorrogasLink.hidden = true;
            }
            if (createGestacionAlert) {
                createGestacionAlert.hidden = true;
            }
            window.setTimeout(() => {
                configureContractDate(createIngreso, createIngresoHint, createIngreso?.value);
                configureContractDate(createTerminacion, createTerminacionHint, createTerminacion?.value);
            });
        });
    }

    if (autoOpen && autoOpen.stage && autoOpen.record) {
        fillEdit(autoOpen.stage, autoOpen.record, { preserveErrors: true });
        const stageInfo = stageConfig[autoOpen.stage];
        const form = stageInfo ? document.getElementById(stageInfo.formId) : null;
        if (form && autoOpen.old) {
            applyOldValues(form, autoOpen.old);
        }
    }
})();
