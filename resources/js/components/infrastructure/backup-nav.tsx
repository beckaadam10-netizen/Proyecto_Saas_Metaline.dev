import { SectionNav } from '@/components/records/section-nav';
import { index as backups } from '@/routes/infrastructure/backups';
import { index as schedules } from '@/routes/infrastructure/schedules';

/** Secciones de Respaldos. */
export function BackupNav() {
    return (
        <SectionNav
            label="Respaldos"
            sections={[
                { label: 'Respaldos', href: backups(), exact: true },
                { label: 'Políticas', href: schedules() },
            ]}
        />
    );
}
