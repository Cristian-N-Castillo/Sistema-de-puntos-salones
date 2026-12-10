<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * Filtros validados del directorio de negocios. Nada de la URL llega sin validar a la consulta.
 */
final readonly class BusinessFilters
{
    public const STATUSES = ['todos', 'publicados', 'borradores'];
    public const SORTS = ['recientes', 'nombre'];
    public const VIEWS = ['lista', 'galeria', 'compacta'];
    public const PER_PAGE = 30;

    public function __construct(
        public string $search = '',
        public string $status = 'todos',
        public string $sort = 'recientes',
        public string $view = 'lista',
        public int $page = 1,
    ) {}

    /** Un valor inválido en la URL se ignora y se usa el predeterminado, sin errores ni redirecciones. */
    public static function fromRequest(Request $request): self
    {
        $pick = fn (string $key, array $allowed, string $default): string => in_array($request->query($key), $allowed, true) ? $request->query($key) : $default;
        $search = $request->query('q');
        $page = filter_var($request->query('pagina'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 10000]]);

        return new self(
            search: is_string($search) ? mb_substr(trim($search), 0, 100) : '',
            status: $pick('estado', self::STATUSES, 'todos'),
            sort: $pick('orden', self::SORTS, 'recientes'),
            view: $pick('vista', self::VIEWS, 'lista'),
            page: $page === false ? 1 : $page,
        );
    }

    /** @return array{q: string, estado: string, orden: string, vista: string, pagina: int} */
    public function toArray(): array
    {
        return ['q' => $this->search, 'estado' => $this->status, 'orden' => $this->sort, 'vista' => $this->view, 'pagina' => $this->page];
    }
}
