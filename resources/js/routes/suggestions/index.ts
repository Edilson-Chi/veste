import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../wayfinder'
/**
* @see \App\Http\Controllers\OutfitSuggestionController::index
* @see app/Http/Controllers/OutfitSuggestionController.php:11
* @route '/suggestions'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/suggestions',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\OutfitSuggestionController::index
* @see app/Http/Controllers/OutfitSuggestionController.php:11
* @route '/suggestions'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\OutfitSuggestionController::index
* @see app/Http/Controllers/OutfitSuggestionController.php:11
* @route '/suggestions'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\OutfitSuggestionController::index
* @see app/Http/Controllers/OutfitSuggestionController.php:11
* @route '/suggestions'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\OutfitSuggestionController::index
* @see app/Http/Controllers/OutfitSuggestionController.php:11
* @route '/suggestions'
*/
const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\OutfitSuggestionController::index
* @see app/Http/Controllers/OutfitSuggestionController.php:11
* @route '/suggestions'
*/
indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\OutfitSuggestionController::index
* @see app/Http/Controllers/OutfitSuggestionController.php:11
* @route '/suggestions'
*/
indexForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

index.form = indexForm

/**
* @see \App\Http\Controllers\OutfitSuggestionController::generate
* @see app/Http/Controllers/OutfitSuggestionController.php:16
* @route '/suggestions/generate'
*/
export const generate = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: generate.url(options),
    method: 'get',
})

generate.definition = {
    methods: ["get","head"],
    url: '/suggestions/generate',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\OutfitSuggestionController::generate
* @see app/Http/Controllers/OutfitSuggestionController.php:16
* @route '/suggestions/generate'
*/
generate.url = (options?: RouteQueryOptions) => {
    return generate.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\OutfitSuggestionController::generate
* @see app/Http/Controllers/OutfitSuggestionController.php:16
* @route '/suggestions/generate'
*/
generate.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: generate.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\OutfitSuggestionController::generate
* @see app/Http/Controllers/OutfitSuggestionController.php:16
* @route '/suggestions/generate'
*/
generate.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: generate.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\OutfitSuggestionController::generate
* @see app/Http/Controllers/OutfitSuggestionController.php:16
* @route '/suggestions/generate'
*/
const generateForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: generate.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\OutfitSuggestionController::generate
* @see app/Http/Controllers/OutfitSuggestionController.php:16
* @route '/suggestions/generate'
*/
generateForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: generate.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\OutfitSuggestionController::generate
* @see app/Http/Controllers/OutfitSuggestionController.php:16
* @route '/suggestions/generate'
*/
generateForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: generate.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

generate.form = generateForm

const suggestions = {
    index: Object.assign(index, index),
    generate: Object.assign(generate, generate),
}

export default suggestions