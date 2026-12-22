<?php

return [
    'enabled' => true,

    'versions' => [
        'legacy' => 1,
        'current' => 2,
    ],
    'citation_template_revision' => 4,

    'appeal' => [
        'business_days' => (int) env('DISCIPLINARY_APPEAL_BUSINESS_DAYS', 3),
        'confirmed' => false,
    ],

    'questionnaire' => [
        'default_title' => 'Preguntas para la diligencia de descargos',
        'default_questions' => [
            1 => '¿Cuál es su fecha de ingreso a la compañía y que cargo desempeña en la actualidad?',
            2 => '¿Conoce usted el Reglamento de Trabajo de Palmas Oleaginosas Bucarelia S.A.S?',
            3 => '¿Conoce sus obligaciones contenidas en el contrato de trabajo?',
        ],
    ],

    'documents' => [
        'header' => 'formato/header.jpg',
        'footer' => 'formato/footer.jpg',
        'layout' => 'faltas_disciplinarias.pdf.layout',
        'paper' => 'letter',
        'orientation' => 'portrait',
        'storage_directory' => 'app/documentos_disciplinarios',
        'generated_state' => 'generado',
    ],

    'document_types' => [
        'citation' => [
            'label' => 'Citación a descargos y formulación de cargos',
            'filename' => 'citacion-y-formulacion-cargos',
        ],
        'questionnaire' => [
            'label' => 'Preguntas preparadas para descargos',
            'filename' => 'preguntas-descargos',
        ],
        'disciplinary_hearing' => [
            'label' => 'Acta de descargos',
            'filename' => 'acta-descargos',
        ],
        'first_decision' => [
            'label' => 'Primera decisión',
            'filename' => 'primera-decision',
        ],
        'appeal_receipt' => [
            'label' => 'Recibimiento de apelación',
            'filename' => 'recibimiento-apelacion',
        ],
        'final_decision' => [
            'label' => 'Decisión final',
            'filename' => 'decision-final',
        ],
        'process_summary' => [
            'label' => 'Resumen del proceso',
            'filename' => 'resumen-proceso',
        ],
    ],

    'states' => [
        1 => [
            'key' => 'reported',
            'label' => 'Por gestionar',
            'next_label' => 'Registrada',
            'badge_class' => 'table-pill--amber',
            'terminal' => false,
        ],
        2 => [
            'key' => 'disciplinary_hearing',
            'label' => 'En descargos',
            'next_label' => 'Citación y descargos',
            'badge_class' => 'table-pill--sky',
            'terminal' => false,
        ],
        3 => [
            'key' => 'pending_decision',
            'label' => 'Por tomar decisión',
            'next_label' => 'Pendiente de decisión',
            'badge_class' => 'table-pill--teal',
            'terminal' => false,
        ],
        4 => [
            'key' => 'first_decision',
            'label' => 'Primera decisión',
            'next_label' => 'Primera decisión pendiente de apelación',
            'badge_class' => 'table-pill--slate',
            'terminal' => false,
        ],
        5 => [
            'key' => 'appeal',
            'label' => 'En apelación',
            'next_label' => 'En revisión de apelación',
            'badge_class' => 'table-pill--rose',
            'terminal' => false,
        ],
        6 => [
            'key' => 'finished',
            'label' => 'Decisión final',
            'next_label' => 'Proceso finalizado',
            'badge_class' => 'table-pill--emerald',
            'terminal' => true,
        ],
        0 => [
            'key' => 'deactivated',
            'label' => 'Desactivada',
            'next_label' => 'Desactivada',
            'badge_class' => 'table-pill--rose',
            'terminal' => true,
        ],
    ],

    'transitions' => [
        0 => [],
        1 => [2, 3],
        2 => [3],
        3 => [4, 6],
        4 => [5, 6],
        5 => [6],
        6 => [],
    ],

    'decisions' => [
        'close_without_sanction' => [
            'label' => 'Cerrar sin sanción',
            'terminal' => true,
            'appealable' => false,
        ],
        'attention_call' => [
            'label' => 'Llamado de atención',
            'terminal' => true,
            'appealable' => false,
        ],
        'sanction' => [
            'label' => 'Sanción',
            'terminal' => false,
            'appealable' => true,
        ],
        'suspension' => [
            'label' => 'Suspensión',
            'terminal' => false,
            'appealable' => true,
        ],
        'contract_termination' => [
            'label' => 'Terminación de contrato',
            'terminal' => false,
            'appealable' => true,
        ],
    ],

    'appeal_resolutions' => [
        'confirm' => [
            'label' => 'Confirmar la primera decisión',
            'requires_final_decision' => false,
            'final_decision' => null,
        ],
        'modify' => [
            'label' => 'Modificar la decisión',
            'requires_final_decision' => true,
            'final_decision' => null,
        ],
        'revoke' => [
            'label' => 'Revocar la medida',
            'requires_final_decision' => false,
            'final_decision' => 'close_without_sanction',
        ],
    ],

    'permissions' => [
        'view' => [1, 2, 7, 9, 10, 11, 12, 13],
        'create' => [1, 2, 7, 9, 10, 11, 12, 13],
        'manage' => [1, 2],
        'import' => [1, 2],
        'report' => [1, 2],
        'notify' => [1, 2],
        'deactivate' => [1],
        'documents' => [1, 2, 7, 9, 10, 11, 12, 13],
    ],

    'legacy' => [
        'version' => 1,
        'default_state' => 1,
        'suspencion_close_without_sanction' => 5,
    ],
];
