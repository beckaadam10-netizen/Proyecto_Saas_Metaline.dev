/**
 * Tabla de datos equivalente a un gráfico, solo para lectores de pantalla:
 * la información de un gráfico nunca depende únicamente de lo visual.
 */
export function ChartDataTable({
    caption,
    columns,
    rows,
}: {
    caption: string;
    columns: [string, string];
    rows: { label: string; value: string }[];
}) {
    return (
        <table className="sr-only">
            <caption>{caption}</caption>
            <thead>
                <tr>
                    <th scope="col">{columns[0]}</th>
                    <th scope="col">{columns[1]}</th>
                </tr>
            </thead>
            <tbody>
                {rows.map((row) => (
                    <tr key={row.label}>
                        <th scope="row">{row.label}</th>
                        <td>{row.value}</td>
                    </tr>
                ))}
            </tbody>
        </table>
    );
}
