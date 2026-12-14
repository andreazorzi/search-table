@php
use App\Classes\Help;
use Illuminate\Support\Facades\Crypt;
    
    // Get modal single and plural names
    $model_name = Str::kebab(class_basename($model));
    $model_plural = Str::plural($model_name);
    
    // Get model fields
    $fields = $model::getTableFields();
    
    // Get pagination parameters
    $query ??= "";
    $advanced ??= [];
    $advanced_values ??= [];
    $modelfilter ??= [];
    $page ??= 1;
    $limit ??= config("searchtable.limit");
    $disableaddbutton ??= false;
    $disablesearchbar ??= false;
    $disabletotalrow ??= false;
    $showadvancefilters ??= false;
    $showexport ??= false;
    $sortable ??= request()->sortable ?? false;
    $sort = request()->sort ?? [];
    $fit ??= false;
    $color ??= null;
    $nomargintop ??= false;
    
    // Get model primary key
    $model_key = $model::getModelKey();
    
    // Prepare query filters
    $filter = [];
    $filter_values = [];
    
    [$search, $sort_fields] = $model::filter([
        "query" => $query,
        "advanced_search" => $advanced,
        "modelfilter" => $modelfilter,
        "sort" => $sort
    ], true);
    
    // Clone search for count rows
    $count = clone($search);
    
    $table_settings = [
        "modelfilter" => Crypt::encryptString(json_encode($modelfilter)),
        "sortable" => $sortable,
        "disableaddbutton" => $disableaddbutton,
        "addRedirect" => $addRedirect ?? null,
        "disablesearchbar" => $disablesearchbar,
        "disabletotalrow" => $disabletotalrow,
        "limit" => $limit
    ];
@endphp
{{-- <div class="row">
    <div class="col-md-12">
        @dump($search->dump())
    </div>
</div> --}}
{{-- <x-search-table-filters.$model_plural-filters /> --}}
@if(!empty($showexport) || !empty($showadvancefilters))
    <div class="row justify-content-center {{!$nomargintop ? "mt-3" : ""}}">
        <div class="col-md-{{$size ?? 8}}">
        <div class="row g-3">
            @if(!empty($showexport))
                <div class="col">
                    <button class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#export-modal"
                        hx-get="{{route($model_plural.'.export', [])}}" hx-target="#request-response" hx-include=".table-filters *, .table-search #filter" hx-swap="none" hx-on::after-request="downloadBase64File(event)" hx-disabled-elt="this"
                        hx-vals='{{json_encode(["modelfilter" => $modelfilter])}}'
                    >
                        <i class="fa-solid fa-file-excel"></i>
                        {{__('search-table::search-table.export')}}
                    </button>
                </div>
            @endif
            @if(!empty($showadvancefilters))
                <div class="col table-filters">
                    @if($showadvancefilters !== "offcanvas")
                        <div class="text-end">
                            <button class="btn btn-primary btn-sm" onclick="$('#advanced-search').toggleClass('d-none')">
                                <i class="fa-brands fa-searchengin"></i>
                                {{__('search-table::search-table.advanced_search')}}
                            </button>
                        </div>
                        <div id="advanced-search" class="row gy-2 d-none">
                            @include("components.search-table-filters.$model_plural-filters")
                        </div>
                    @else
                        <div class="text-end">
                            <button class="btn btn-primary btn-sm" data-bs-toggle="offcanvas" href="#filters" role="button" aria-controls="filters">
                                <i class="fa-brands fa-searchengin"></i>
                                {{__('search-table::search-table.advanced_search')}}
                            </button>
                        </div>
                        <div class="offcanvas offcanvas-end" tabindex="-1" id="filters" aria-labelledby="filtersLabel">
                            <div class="offcanvas-header">
                                <h5 class="offcanvas-title" id="filtersLabel">Filtri</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="offcanvas" data-bs-target="#filters" aria-label="Close"></button>
                            </div>
                            <div class="offcanvas-body">
                                <div class="row g-3">
                                    @include("components.search-table-filters.$model_plural-filters")
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
            @endif
        </div>
        </div>
    </div>
@endif
<div class="row justify-content-center mt-3">
    <div id="table-container" class="col-md-{{$size ?? 8}} overflow-hidden">
        <div class="ruler"></div>
        <table class="{{$model_plural}}-table table-search table table-hover table-striped {{$fit ? "table-fit" : ""}} rounded-4 overflow-hidden">
            {{-- Table header --}}
            <thead>
                <tr class="table-dark">
                    <th colspan="100%">
                        <div class="container-fluid px-0">
                            <div class="row">
                                @empty($disablesearchbar)
                                    {{-- Filter input --}}
                                    <div class="col align-self-center">
                                        <input type="text" id="filter" name="filter" class="form-control p-1" value="{{$query}}" placeholder="Cerca" 
                                            hx-get="{{route($model_plural.'.index')}}" hx-trigger="keyup changed" hx-target="#{{$model_plural}}-table-data" hx-include="[name^='advanced_search'], .table-search .sort input[type='hidden']"
                                            hx-vals='{{json_encode($table_settings)}}'
                                            >
                                    </div>
                                @endempty
                                
                                {{-- Add new button --}}
                                @empty($disableaddbutton)
                                    <div class="col-{{$disablesearchbar ? "12" : "auto"}} py-2 ps-0 text-end">
                                        @if(!empty($addRedirect))
                                            <a href="{{$addRedirect}}" class="text-white">
                                                <i role="button" class="add-new fa-solid fa-plus pe-2"></i>
                                            </a>
                                        @else
                                            <i role="button" id="add-new-{{$model_name}}" class="add-new fa-solid fa-plus pe-2"
                                                data-bs-target="#modal" data-bs-toggle="modal"
                                                hx-get="{{route($model_plural.".create", [])}}" hx-target="#modal .modal-content"
                                                hx-vals='{{json_encode($table_settings)}}'
                                                ></i>
                                        @endif
                                    </div>
                                @endempty
                            </div>
                        </div>
                    </th>
                </tr>
            </thead>
        
            {{-- Table body --}}
            <tbody id="{{$model_plural}}-table-data" class="overflow-hidden">
                @fragment("search-table-body")
                    <tr>
                        <td class="p-0">
                            <div class="overflow-auto">
                                <table class="table table-hover table-striped table-fit mb-0">
                                    {{-- <tr>
                                        <td>
                                            @dump($search->dumpRawSql())
                                        </td>
                                    </tr> --}}
                                    <tr class="table-dark">
                                        {{-- Fields header --}}
                                        @foreach ($fields as $key => $field)
                                            @continue($field["hidden"] ?? false)
                                            <th
                                                @if($sortable)
                                                    role="button" class="sort user-select-none" data-column="{{$key}}"
                                                @endif
                                            >
                                                @if($sortable)
                                                    @php
                                                        $icons = ["asc" => "fa-sort-up", "desc" => "fa-sort-down"];
                                                    @endphp
                                                    <i class="fa-solid {{$icons[$sort_fields[$key] ?? ""] ?? "fa-sort"}} fa-fw"></i>
                                                    <input type="hidden" name="sort[{{$key}}]" value="{{$sort_fields[$key] ?? ""}}">
                                                @endif
                                                {{$field["custom-label"] ?? Str::ucfirst(__("validation.attributes.".$key))}}
                                            </th>
                                        @endforeach
                                        {{-- Primary column header --}}
                                        @if (method_exists($model, "getTableActions") && count($model->getTableActions($model_plural, $model->{$model_key})) > 0)
                                            <th class="text-end sticky-end">Gestisci</th>
                                        @else
                                            <th></th>
                                        @endif
                                    </tr>
                                    {{-- Loop trough results --}}
                                    @foreach ($search->paginate($limit, ['*'], 'page', $page) as $model_obj)
                                        <tr class="" data-id="{{($model_obj->{$model_key})}}">
                                            {{-- Model fields --}}
                                            @foreach ($fields as $key => $field)
                                                @continue($field["hidden"] ?? false)
                                                <td>{!!(!empty($field["custom-value"]) ? $model_obj->{$field["custom-value"]}() : $model_obj->{$key})!!}</td>
                                            @endforeach
                                            @if (method_exists($model, "getTableActions") && count($model_obj->getTableActions($model_plural, $model->{$model_key})) > 0)
                                                {{-- Model edit button --}}
                                                <td class="text-end text-nowrap sticky-end">
                                                    @foreach ($model_obj->getTableActions($model_plural, $model_obj->{$model_key}) as $action)
                                                        @continue(is_null($action))
                                                        @isset($action["url"])
                                                            <a href="{{$action["url"]}}" class="d-inline-block ms-3 text-decoration-none text-black" {!!$action["attributes"] ?? ""!!}>
                                                                {!!$action["content"]!!}
                                                            </a>
                                                        @else
                                                            <span class="d-inline-block ms-3" title="{{$action["title"] ?? ""}}" {!!$action["attributes"]!!} role="button">
                                                                {!!$action["content"]!!}
                                                            </span>
                                                        @endisset
                                                    @endforeach
                                                </td>
                                            @else
                                                <td></td>
                                            @endif
                                        </tr>
                                    @endforeach
                                    
                                    {{-- Table totals row --}}
                                    @if (!$disabletotalrow)
                                        <tr class="table-dark">
                                            {{-- Fields totals --}}
                                            @foreach ($fields as $key => $field)
                                                @continue($field["hidden"] ?? false)
                                                @php
                                                    $sum = "";
                                                    if($field["sum"] ?? false) {
                                                        $sum_query = clone($count);
                                                        $sum = $sum_query->sum($key);
                                                        if($field["sum"] == "currency"){
                                                            $sum = number_format($sum, 2, ",", ".")." €";
                                                        }
                                                    }
                                                @endphp
                                                <th class="text-{{($field["align"] ?? null) == "right" ? "end" : "start"}}">
                                                    {{$sum}}
                                                </th>
                                            @endforeach
                                            {{-- Row count --}}
                                            @php
                                                $count_query = clone($count);
                                                $total_rows = $count_query->count();
                                            @endphp
                                            <th class="text-end sticky-end">
                                                {{$total_rows}}
                                            </th>
                                        </tr>
                                    @endif
                                </table>
                            </div>
                        </td>
                    </tr>
                    <tr class="table-dark">
                        <td class="text-center" colspan="100%">
                            <div class="row">
                                <div class="col text-end align-self-center">
                                    <button class="paginator text-white bg-transparent border-0" data-action="previous">
                                        <i class="fa-solid fa-chevron-left"></i>
                                    </button>
                                </div>
                                <div class="col-auto align-self-center">
                                    <input type="hidden" name="advanced_search[blank]" value="">
                                    <input type="text" id="page" name="page" class="table-page" value="{{$page}}"
                                        hx-get="{{route($model_plural.'.index')}}" hx-trigger="keyup changed, change" hx-target="#{{$model_plural}}-table-data" hx-include="[name='filter'],[name^='advanced_search'], .table-search .sort input[type='hidden']"
                                        hx-vals='{{json_encode($table_settings)}}'
                                        >
                                    /
                                    <span id="last-page">{{ceil($count->count() / $limit)}}</span>
                                </div>
                                <div class="col text-start align-self-center">
                                    <button class="paginator text-white bg-transparent border-0" data-action="next">
                                        <i class="fa-solid fa-chevron-right"></i>
                                    </button>
                                </div>
                            </div>
                        </td>
                    </tr>
                    @isset ($fragment)
                        <script>
                            setTableSize();
                        </script>
                    @endisset
                @endfragment
            </tbody>
        </table>
    </div>
</div>

<script>
    document.addEventListener("click", function(e){
        for (var el=e.target; el && el!=this; el=el.parentNode){
            if(el.matches('.paginator')){
                let action = $(el).attr("data-action");
                let current_page = parseInt($("#page").val());
                let last_page = parseInt($("#last-page").text());
                
                if(action == "previous"){
                    current_page -= current_page > 1;
                }
                else if(action == "next"){
                    current_page += current_page < last_page;
                }
                
                $("#page").val(current_page);
                htmx.trigger("#page", "change");
                
                break;
            }
            else if(el.matches('.sort')){
                let column = $(el).attr("data-column");
                $(".sort:not([data-column='"+column+"']) input[type='hidden']").val("");
                
                let current_sort = $(el).find("input").val();
                let next_sort = {
                    "": "asc",
                    "asc": "desc",
                    "desc": "",
                };
                
                $("#page").val(1);
                $(el).find("input").val(next_sort[current_sort]);
                htmx.trigger("#page", "change");
                
                break;
            }
        }
    }, false);
    
    function setTableSize(){
        setTimeout(() => {
            $(".{{$model_plural}}-table div.overflow-auto").css("width", ($("#table-container .ruler").innerWidth())+"px");
        }, 20);
    }
    
    document.addEventListener("DOMContentLoaded", function() {
        setTableSize();
        
        $(window).resize(function(){
            setTableSize();
        });
    });
</script>

<style>
    .{{$model_plural}}-table{
        &.table-fit{
            td, th{
                
                &:not(:last-child){
                    width: 1%;
                    padding-right: 20px;
                    white-space: nowrap;
                }
            }
        }
        
        tr:not(.table-dark){
            & > :is(td, th){
                --bs-table-bg: #ffffff;
            }
        }
    
        .sticky-end{
            position: sticky;
            right: 0;
            
            &::before{
                content: "";
                display: block;
                position: absolute;
                top: 0;
                left: 0;
                height: 100%;
                width: 100%;
                /* background: {{$color ?? "#e0e0e0"}}; */
                box-shadow: 0px 0px 10px rgba(0, 0, 0, 0.1);
                pointer-events: none;
            }
        }
    }
    
    
    
    @isset($color)
        .{{$model_plural}}-table.table-dark{
            --bs-table-bg: {{$color}} !important;
            --bs-table-border-color: {{$color}} !important;
            
            & *{
                --bs-table-accent-bg: {{$color}} !important;
            }
        }
    @else
        .{{$model_plural}}-table.table-dark{
            --bs-table-bg: #212529 !important;
            --bs-table-border-color: #212529 !important;
            
            & *{
                --bs-table-accent-bg: #212529 !important;
            }
        }
    @endisset
</style>