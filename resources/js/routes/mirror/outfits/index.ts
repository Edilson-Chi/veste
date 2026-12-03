import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../wayfinder'
/**
* @see \App\Mirror\OutfitController::store
* @see app/Mirror/OutfitController.php:24
* @route '/mirror/outfits'
*/
export const store = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/mirror/outfits',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Mirror\OutfitController::store
* @see app/Mirror/OutfitController.php:24
* @route '/mirror/outfits'
*/
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options)
}

/**
* @see \App\Mirror\OutfitController::store
* @see app/Mirror/OutfitController.php:24
* @route '/mirror/outfits'
*/
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

/**
* @see \App\Mirror\OutfitController::store
* @see app/Mirror/OutfitController.php:24
* @route '/mirror/outfits'
*/
const storeForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

/**
* @see \App\Mirror\OutfitController::store
* @see app/Mirror/OutfitController.php:24
* @route '/mirror/outfits'
*/
storeForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

store.form = storeForm

/**
* @see \App\Mirror\OutfitController::destroy
* @see app/Mirror/OutfitController.php:52
* @route '/mirror/outfits/{outfit}'
*/
export const destroy = (args: { outfit: number | { id: number } } | [outfit: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

destroy.definition = {
    methods: ["delete"],
    url: '/mirror/outfits/{outfit}',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Mirror\OutfitController::destroy
* @see app/Mirror/OutfitController.php:52
* @route '/mirror/outfits/{outfit}'
*/
destroy.url = (args: { outfit: number | { id: number } } | [outfit: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { outfit: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { outfit: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            outfit: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        outfit: typeof args.outfit === 'object'
        ? args.outfit.id
        : args.outfit,
    }

    return destroy.definition.url
            .replace('{outfit}', parsedArgs.outfit.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Mirror\OutfitController::destroy
* @see app/Mirror/OutfitController.php:52
* @route '/mirror/outfits/{outfit}'
*/
destroy.delete = (args: { outfit: number | { id: number } } | [outfit: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

/**
* @see \App\Mirror\OutfitController::destroy
* @see app/Mirror/OutfitController.php:52
* @route '/mirror/outfits/{outfit}'
*/
const destroyForm = (args: { outfit: number | { id: number } } | [outfit: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroy.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Mirror\OutfitController::destroy
* @see app/Mirror/OutfitController.php:52
* @route '/mirror/outfits/{outfit}'
*/
destroyForm.delete = (args: { outfit: number | { id: number } } | [outfit: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroy.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

destroy.form = destroyForm

const outfits = {
    store: Object.assign(store, store),
    destroy: Object.assign(destroy, destroy),
}

export default outfits