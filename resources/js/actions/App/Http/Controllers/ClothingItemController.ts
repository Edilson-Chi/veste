import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\ClothingItemController::index
* @see app/Http/Controllers/ClothingItemController.php:23
* @route '/closet'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/closet',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\ClothingItemController::index
* @see app/Http/Controllers/ClothingItemController.php:23
* @route '/closet'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\ClothingItemController::index
* @see app/Http/Controllers/ClothingItemController.php:23
* @route '/closet'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\ClothingItemController::index
* @see app/Http/Controllers/ClothingItemController.php:23
* @route '/closet'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\ClothingItemController::index
* @see app/Http/Controllers/ClothingItemController.php:23
* @route '/closet'
*/
const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\ClothingItemController::index
* @see app/Http/Controllers/ClothingItemController.php:23
* @route '/closet'
*/
indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\ClothingItemController::index
* @see app/Http/Controllers/ClothingItemController.php:23
* @route '/closet'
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
* @see \App\Http\Controllers\ClothingItemController::update
* @see app/Http/Controllers/ClothingItemController.php:114
* @route '/closet/items/{clothingItem}'
*/
export const update = (args: { clothingItem: number | { id: number } } | [clothingItem: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: update.url(args, options),
    method: 'patch',
})

update.definition = {
    methods: ["patch"],
    url: '/closet/items/{clothingItem}',
} satisfies RouteDefinition<["patch"]>

/**
* @see \App\Http\Controllers\ClothingItemController::update
* @see app/Http/Controllers/ClothingItemController.php:114
* @route '/closet/items/{clothingItem}'
*/
update.url = (args: { clothingItem: number | { id: number } } | [clothingItem: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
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

    return update.definition.url
            .replace('{clothingItem}', parsedArgs.clothingItem.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\ClothingItemController::update
* @see app/Http/Controllers/ClothingItemController.php:114
* @route '/closet/items/{clothingItem}'
*/
update.patch = (args: { clothingItem: number | { id: number } } | [clothingItem: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: update.url(args, options),
    method: 'patch',
})

/**
* @see \App\Http\Controllers\ClothingItemController::update
* @see app/Http/Controllers/ClothingItemController.php:114
* @route '/closet/items/{clothingItem}'
*/
const updateForm = (args: { clothingItem: number | { id: number } } | [clothingItem: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PATCH',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\ClothingItemController::update
* @see app/Http/Controllers/ClothingItemController.php:114
* @route '/closet/items/{clothingItem}'
*/
updateForm.patch = (args: { clothingItem: number | { id: number } } | [clothingItem: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PATCH',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

update.form = updateForm

/**
* @see \App\Http\Controllers\ClothingItemController::destroy
* @see app/Http/Controllers/ClothingItemController.php:134
* @route '/closet/items/{clothingItem}'
*/
export const destroy = (args: { clothingItem: number | { id: number } } | [clothingItem: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

destroy.definition = {
    methods: ["delete"],
    url: '/closet/items/{clothingItem}',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\ClothingItemController::destroy
* @see app/Http/Controllers/ClothingItemController.php:134
* @route '/closet/items/{clothingItem}'
*/
destroy.url = (args: { clothingItem: number | { id: number } } | [clothingItem: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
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

    return destroy.definition.url
            .replace('{clothingItem}', parsedArgs.clothingItem.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\ClothingItemController::destroy
* @see app/Http/Controllers/ClothingItemController.php:134
* @route '/closet/items/{clothingItem}'
*/
destroy.delete = (args: { clothingItem: number | { id: number } } | [clothingItem: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

/**
* @see \App\Http\Controllers\ClothingItemController::destroy
* @see app/Http/Controllers/ClothingItemController.php:134
* @route '/closet/items/{clothingItem}'
*/
const destroyForm = (args: { clothingItem: number | { id: number } } | [clothingItem: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroy.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\ClothingItemController::destroy
* @see app/Http/Controllers/ClothingItemController.php:134
* @route '/closet/items/{clothingItem}'
*/
destroyForm.delete = (args: { clothingItem: number | { id: number } } | [clothingItem: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroy.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

destroy.form = destroyForm

/**
* @see \App\Http\Controllers\ClothingItemController::image
* @see app/Http/Controllers/ClothingItemController.php:103
* @route '/closet/items/{clothingItem}/image'
*/
export const image = (args: { clothingItem: number | { id: number } } | [clothingItem: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: image.url(args, options),
    method: 'get',
})

image.definition = {
    methods: ["get","head"],
    url: '/closet/items/{clothingItem}/image',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\ClothingItemController::image
* @see app/Http/Controllers/ClothingItemController.php:103
* @route '/closet/items/{clothingItem}/image'
*/
image.url = (args: { clothingItem: number | { id: number } } | [clothingItem: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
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

    return image.definition.url
            .replace('{clothingItem}', parsedArgs.clothingItem.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\ClothingItemController::image
* @see app/Http/Controllers/ClothingItemController.php:103
* @route '/closet/items/{clothingItem}/image'
*/
image.get = (args: { clothingItem: number | { id: number } } | [clothingItem: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: image.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\ClothingItemController::image
* @see app/Http/Controllers/ClothingItemController.php:103
* @route '/closet/items/{clothingItem}/image'
*/
image.head = (args: { clothingItem: number | { id: number } } | [clothingItem: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: image.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\ClothingItemController::image
* @see app/Http/Controllers/ClothingItemController.php:103
* @route '/closet/items/{clothingItem}/image'
*/
const imageForm = (args: { clothingItem: number | { id: number } } | [clothingItem: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: image.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\ClothingItemController::image
* @see app/Http/Controllers/ClothingItemController.php:103
* @route '/closet/items/{clothingItem}/image'
*/
imageForm.get = (args: { clothingItem: number | { id: number } } | [clothingItem: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: image.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\ClothingItemController::image
* @see app/Http/Controllers/ClothingItemController.php:103
* @route '/closet/items/{clothingItem}/image'
*/
imageForm.head = (args: { clothingItem: number | { id: number } } | [clothingItem: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: image.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

image.form = imageForm

/**
* @see \App\Http\Controllers\ClothingItemController::create
* @see app/Http/Controllers/ClothingItemController.php:59
* @route '/add'
*/
export const create = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: create.url(options),
    method: 'get',
})

create.definition = {
    methods: ["get","head"],
    url: '/add',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\ClothingItemController::create
* @see app/Http/Controllers/ClothingItemController.php:59
* @route '/add'
*/
create.url = (options?: RouteQueryOptions) => {
    return create.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\ClothingItemController::create
* @see app/Http/Controllers/ClothingItemController.php:59
* @route '/add'
*/
create.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: create.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\ClothingItemController::create
* @see app/Http/Controllers/ClothingItemController.php:59
* @route '/add'
*/
create.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: create.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\ClothingItemController::create
* @see app/Http/Controllers/ClothingItemController.php:59
* @route '/add'
*/
const createForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: create.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\ClothingItemController::create
* @see app/Http/Controllers/ClothingItemController.php:59
* @route '/add'
*/
createForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: create.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\ClothingItemController::create
* @see app/Http/Controllers/ClothingItemController.php:59
* @route '/add'
*/
createForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: create.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

create.form = createForm

/**
* @see \App\Http\Controllers\ClothingItemController::store
* @see app/Http/Controllers/ClothingItemController.php:73
* @route '/add'
*/
export const store = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/add',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\ClothingItemController::store
* @see app/Http/Controllers/ClothingItemController.php:73
* @route '/add'
*/
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\ClothingItemController::store
* @see app/Http/Controllers/ClothingItemController.php:73
* @route '/add'
*/
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\ClothingItemController::store
* @see app/Http/Controllers/ClothingItemController.php:73
* @route '/add'
*/
const storeForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\ClothingItemController::store
* @see app/Http/Controllers/ClothingItemController.php:73
* @route '/add'
*/
storeForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

store.form = storeForm

const ClothingItemController = { index, update, destroy, image, create, store }

export default ClothingItemController