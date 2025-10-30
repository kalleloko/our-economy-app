<?php

namespace App\Services;

use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use \Illuminate\Pagination\UrlWindow;
use Illuminate\Support\Arr;
use Carbon\Carbon;

class DatePaginator extends LengthAwarePaginator
{

    /**
     * The total number of items before slicing.
     *
     * @var int
     */
    protected $total;

    /**
     * The last available page.
     *
     * @var int
     */
    protected $lastPage;

    protected $dateType = 'month';

    private string $dateFormat = 'Ym';

    protected $pageName = 'date';

    protected $firstDate = 0;

    protected $carbonDate;

    private array $did = [];


    /**
     * Create a new paginator instance.
     *
     * @param  mixed  $items
     * @param  int  $total
     * @param  int  $perPage
     * @param  int|null  $currentPage
     * @param  array  $options  (path, query, fragment, pageName)
     * @return void
     */
    public function __construct($items, $total, $perPage, $currentPage = null, array $options = [])
    {
        $this->options = $options;

        foreach ($options as $key => $value) {
            $this->{$key} = $value;
        }

        $this->dateFormat = match ($this->dateType) {
            'day' => 'Ymd',
            'month' => 'Ym',
            'year' => 'Y',
            default => 'Ym'
        };
        $this->firstDate = (int) Carbon::parse($this->firstDate)->format($this->dateFormat);

        $this->total = $total;
        $this->perPage = (int) $perPage;
        $this->lastPage = $this->dateToInt();
        $this->path = $this->path !== '/' ? rtrim($this->path, '/') : $this->path;
        $this->currentPage = $this->setCurrentPage($currentPage, $this->pageName);
        $this->carbonDate = $this->intToDate($this->currentPage);

        $this->items = $items instanceof Collection ? $items : Collection::make($items);
    }

    /**
     * Get the current page for the request.
     *
     * mod!
     *
     * @param  int  $currentPage
     * @param  string  $pageName
     * @return int
     */
    protected function setCurrentPage($currentPage, $pageName)
    {
        $currentPage = $this->dateToInt($currentPage ?? null);

        return $this->isValidDate($currentPage) ? (int) $currentPage : $this->dateToInt();
    }

    private function dateToInt($date = null)
    {
        if ($date) {
            $year = str_replace('-', '', (string) $date);
            $year = substr($year, 0, 4);
            return (int) Carbon::parse($date)->setYear($year)->format($this->dateFormat);
        }
        return (int) Carbon::now()->format($this->dateFormat);
    }

    private function intToDate($int): Carbon
    {
        [$y, $m, $d] = $this->splitDateInt($int);

        return match ($this->dateType) {
            'day' => Carbon::parse("$y-$m-$d"),
            'month' => Carbon::parse("$y-$m"),
            'year' => Carbon::parse($y)->setYear($y),
            default => Carbon::parse("$y-$m")
        };
    }

    private function splitDateInt($int): array
    {
        $date = (string) $int;
        $y = (int) substr($date, 0, 4);
        $m = (int) substr($date, 4, 2);
        $d = (int) substr($date, 6, 2);
        return [$y, $m, $d];
    }

    private function intToFormattedDate($int): string
    {
        $format = match ($this->dateType) {
            'day' => 'Y-m-d',
            'month' => 'Y-m',
            'year' => 'Y',
            default => 'Y-m'
        };
        return $this->intToDate($int)->format($format);
    }
    private function isValidDate($date)
    {
        if (!is_numeric($date)) {
            return false;
        }
        return match ($this->dateType) {
            'day' => strlen((string) $date) === 8,
            'month' => strlen((string) $date) === 6,
            'year' => strlen((string) $date) === 4,
            default => strlen((string) $date) === 6
        };
    }

    /**
     * Render the paginator using the given view.
     *
     * @param  string|null  $view
     * @param  array  $data
     * @return \Illuminate\Contracts\Support\Htmlable
     */
    public function links($view = null, $data = [])
    {
        return $this->render($view, $data);
    }

    /**
     * Render the paginator using the given view.
     *
     * @param  string|null  $view
     * @param  array  $data
     * @return \Illuminate\Contracts\Support\Htmlable
     */
    public function render($view = null, $data = [])
    {
        return static::viewFactory()->make($view ?: static::$defaultView, array_merge($data, [
            'paginator' => $this,
            'elements' => $this->elements(),
        ]));
    }

    // public function currentPage()
    // {
    //     return $this->currentPage;
    // }

    /**
     * Get the paginator links as a collection (for JSON responses).
     *
     * @return \Illuminate\Support\Collection
     */
    public function linkCollection()
    {
        return collect($this->elements())->flatMap(function ($item) {
            if (!is_array($item)) {
                return [['url' => null, 'label' => '...', 'active' => false]];
            }

            return collect($item)->map(function ($url, $page) {
                return [
                    'url' => $url,
                    'label' => (string) $page,
                    'active' => $this->currentPage() === $page,
                ];
            });
        })->prepend([
            'url' => $this->previousPageUrl(),
            'label' => function_exists('__') ? __('pagination.previous') : 'Previous',
            'active' => false,
        ])->push([
            'url' => $this->nextPageUrl(),
            'label' => function_exists('__') ? __('pagination.next') : 'Next',
            'active' => false,
        ]);
    }

    protected function subFromDate(int|Carbon|null $date = null, int $amount = 1): Carbon|int
    {
        if (!$date) {
            $date = $this->carbonDate;
        }
        $returnInt = false;
        if (is_int($date)) {
            $date = $this->intToDate($date);
            $returnInt = true;
        }
        $newDate =  match ($this->dateType) {
            'day' => $date->copy()->subDay($amount),
            'month' => $date->copy()->subMonth($amount),
            'year' => $date->copy()->subYear($amount),
            default => $date->copy()->subMonth($amount)
        };
        return $returnInt ? $this->dateToInt($newDate) : $newDate;
    }

    protected function addToDate(int|Carbon|null $date = null, int $amount = 1): Carbon|int
    {
        if (!$date) {
            $date = $this->carbonDate;
        }
        $returnInt = false;
        if (is_int($date)) {
            $date = $this->intToDate($date);
            $returnInt = true;
        }
        $newDate = match ($this->dateType) {
            'day' => $date->copy()->addDay($amount),
            'month' => $date->copy()->addMonth($amount),
            'year' => $date->copy()->addYear($amount),
            default => $date->copy()->addMonth($amount)
        };
        return $returnInt ? $this->dateToInt($newDate) : $newDate;
    }

    /**
     * Get the URL for the previous page.
     *
     * mod!
     *
     * @return string|null
     */
    public function previousPageUrl()
    {
        if ($this->firstDate === $this->currentPage) {
            return null;
        }
        $newDate = $this->subFromDate();
        return $this->url($this->dateToInt($newDate));
    }


    /**
     * Create a range of pagination URLs.
     *
     * mod!
     *
     * @param  int  $start
     * @param  int  $end
     * @return array
     */
    public function getUrlRange($start, $end)
    {
        $len = $end - $start;
        if ($start === 1) {
            $start = $this->firstDate;
            $end = $this->addToDate($start, $len);
        } else {
            [, $m, $d] = $this->splitDateInt($start);
            $x = 0;
            if ($d && $d > 31) {
                $x = $d;
            } elseif ($m && $m > 12) {
                $x = $m;
            }
            if ($x) {
                $diff = 101 - $x;
                $tempStart = $start + $diff;
                $start = $this->subFromDate($tempStart, $diff);
            }
        }
        if ($start < $this->addToDate($this->firstDate, 2)) {
            $start = $this->firstDate;
        }
        $end = $this->addToDate($start, $len);
        if ($end > $this->subFromDate($this->lastPage, 2)) {
            $end = $this->lastPage;
        }

        $res = [];
        $intDate = $start;
        [$currentY] = $this->splitDateInt($this->currentPage());

        $prevPrintedY = '';
        // $current = $this->currentPage();
        while ($intDate <= $end) {
            if ($this->did[$intDate] ?? false) {
                $intDate = $this->addToDate($intDate);
                continue;
            }
            $carbonDate = $this->intToDate($intDate);
            [$dateY] = $this->splitDateInt($intDate);
            $isCurrent = $intDate === $this->currentPage();
            $showYear = $this->dateType !== 'year' && ($isCurrent || ($dateY !== $currentY && $prevPrintedY !== $dateY));
            $dateFormat = match ($this->dateType) {
                'day' => "d M",
                'month' => "M",
                'year' => 'Y',
                default => "M"
            };
            $prevPrintedY = $dateY;
            $this->did[$intDate] = $intDate;
            $res[$intDate] = [
                'url' => $this->url($intDate),
                'label' => ($showYear ? sprintf('<strong class="year">%s</strong> ', $dateY) : '') . $carbonDate->format($dateFormat),
            ];
            $intDate = $this->addToDate($intDate);
        }

        return $res;
    }

    /**
     * Determine if the paginator is on the first page.
     *
     * mod!
     *
     * @return bool
     */
    public function onFirstPage()
    {
        return $this->currentPage() <= $this->firstDate;
    }

    /**
     * Get the URL for a given page number.
     *
     * mod!
     *
     * @param  int  $page
     * @return string
     */
    public function url($page)
    {
        if (!$this->isValidDate($page)) {
            $page = Carbon::now()->format($this->dateFormat);
        }

        // If we have any extra query string key / value pairs that need to be added
        // onto the URL, we will put them in query string form and then attach it
        // to the URL. This allows for extra information like sortings storage.
        $parameters = [$this->pageName => $this->intToFormattedDate($page)];

        if (count($this->query) > 0) {
            $parameters = array_merge($this->query, $parameters);
        }

        return $this->path()
            . (str_contains($this->path(), '?') ? '&' : '?')
            . Arr::query($parameters)
            . $this->buildFragment();
    }

    /**
     * Get the array of elements to pass to the view.
     *
     * @return array
     */
    protected function elements()
    {
        $window = UrlWindow::make($this);
        $first = is_array($window['first']) ? $window['first'] : [];
        $slider = is_array($window['slider']) ? $window['slider'] : [];
        $last = is_array($window['last']) ? $window['last'] : [];
        $firstIsConsequtive = $this->addToDate(array_key_last($first)) === array_key_first($slider);
        $lastIsConsequtive = $this->subFromDate(array_key_first($last)) === array_key_last($slider);
        return array_filter([
            $first,
            $slider && !$firstIsConsequtive ? '...' : null,
            $slider,
            $last && !$lastIsConsequtive ? '...' : null,
            $last,
        ]);
    }

    /**
     * Get the total number of items being paginated.
     *
     * @return int
     */
    public function total()
    {
        return $this->total;
    }

    /**
     * Determine if there are more items in the data source.
     *
     * @return bool
     */
    public function hasMorePages()
    {
        return $this->currentPage() < $this->lastPage();
    }

    /**
     * Get the URL for the next page.
     *
     * @return string|null
     */
    public function nextPageUrl()
    {
        if ($this->hasMorePages()) {
            $newDate = $this->addToDate();
            return $this->url($this->dateToInt($newDate));
        }
    }

    /**
     * Get the last page.
     *
     * @return int
     */
    public function lastPage()
    {
        return $this->lastPage;
    }

    /**
     * Get the instance as an array.
     *
     * @return array
     */
    public function toArray()
    {
        return [
            'current_page' => $this->currentPage(),
            'data' => $this->items->toArray(),
            'first_page_url' => $this->url($this->firstDate),
            'from' => $this->firstItem(),
            'last_page' => $this->lastPage(),
            'last_page_url' => $this->url($this->lastPage()),
            'links' => $this->linkCollection()->toArray(),
            'next_page_url' => $this->nextPageUrl(),
            'path' => $this->path(),
            'per_page' => $this->perPage(),
            'prev_page_url' => $this->previousPageUrl(),
            'to' => $this->lastItem(),
            'total' => $this->total(),
        ];
    }

    /**
     * Convert the object into something JSON serializable.
     *
     * @return array
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }

    /**
     * Convert the object to its JSON representation.
     *
     * @param  int  $options
     * @return string
     */
    public function toJson($options = 0)
    {
        return json_encode($this->jsonSerialize(), $options);
    }
}
