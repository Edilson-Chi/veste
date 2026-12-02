import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../wayfinder'
import outfits from './outfits'
/**
* @see \App\Mirror\MirrorController::cutout
* @see app/Mirror/MirrorController.php:66
* @route '/mirror/pieces/{clothingItem}/cutout'
*/
export const cutout = (args: { clothingItem: number | { id: number } } | [clothingItem: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: cutout.url(args, options),
    method: 'get',
})

cutout.definition = {
    methods: ["get","head"],
    url: '/mirror/pieces/{clothingItem}/cutout',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Mirror\MirrorController::cutout
* @see app/Mirror/MirrorController.php:66
* @route '/mirror/pieces/{clothingItem}/cutout'
*/
cutout.url = (args: { clothingItem: number | { id: number } } | [clothingItem: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { clothingItem: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { clothingItem: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            clothingItem: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        clothingItem: typeof args.clothingItem === 'object'
        ? args.clothingItem.id
        : args.clothingItem,
    }

    return cutout.definition.url
            .replace('{clothingItem}', parsedArgs.clothingItem.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Mirror\MirrorController::cutout
* @see app/Mirror/MirrorController.php:66
* @route '/mirror/pieces/{clothingItem}/cutout'
*/
cutout.get = (args: { clothingItem: number | { id: number } } | [clothingItem: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: cutout.url(args, options),
    method: 'get',
})

/**
* @see \App\Mirror\MirrorController::cutout
* @see app/Mirror/MirrorController.php:66
* @route '/mirror/pieces/{clothingItem}/cutout'
*/
cutout.head = (args: { clothingItem: number | { id: number } } | [clothingItem: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: cutout.url(args, options),
    method: 'head',
})

/**
* @see \App\Mirror\MirrorController::cutout
* @see app/Mirror/MirrorController.php:66
* @route '/mirror/pieces/{clothingItem}/cutout'
*/
const cutoutForm = (args: { clothingItem: number | { id: number } } | [clothingItem: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: cutout.url(args, options),
    method: 'get',
})

/**
* @see \App\Mirror\MirrorController::cutout
* @see app/Mirror/MirrorController.php:66
* @route '/mirror/pieces/{clothingItem}/cutout'
*/
cutoutForm.get = (args: { clothingItem: number | { id: number } } | [clothingItem: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: cutout.url(args, options),
    method: 'get',
})

/**
* @see \App\Mirror\MirrorController::cutout
* @see app/Mirror/MirrorController.php:66
* @route '/mirror/pieces/{clothingItem}/cutout'
*/
cutoutForm.head = (args: { clothingItem: number | { id: number } } | [clothingItem: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: cutout.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

cutout.form = cutoutForm

const mirror = {
    outfits: Object.assign(outfits, outfits),
    cutout: Object.assign(cutout, cutout),
}

export default mirror