import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../wayfinder'
/**
* @see \Illuminate\Routing\ViewController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/ViewController.php:32
* @route '/signup'
*/
const ViewControllerbace5c65365b4f6926beb0e91b4ec296 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ViewControllerbace5c65365b4f6926beb0e91b4ec296.url(options),
    method: 'get',
})

ViewControllerbace5c65365b4f6926beb0e91b4ec296.definition = {
    methods: ["get","head"],
    url: '/signup',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Illuminate\Routing\ViewController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/ViewController.php:32
* @route '/signup'
*/
ViewControllerbace5c65365b4f6926beb0e91b4ec296.url = (options?: RouteQueryOptions) => {
    return ViewControllerbace5c65365b4f6926beb0e91b4ec296.definition.url + queryParams(options)
}

/**
* @see \Illuminate\Routing\ViewController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/ViewController.php:32
* @route '/signup'
*/
ViewControllerbace5c65365b4f6926beb0e91b4ec296.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ViewControllerbace5c65365b4f6926beb0e91b4ec296.url(options),
    method: 'get',
})

/**
* @see \Illuminate\Routing\ViewController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/ViewController.php:32
* @route '/signup'
*/
ViewControllerbace5c65365b4f6926beb0e91b4ec296.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: ViewControllerbace5c65365b4f6926beb0e91b4ec296.url(options),
    method: 'head',
})

/**
* @see \Illuminate\Routing\ViewController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/ViewController.php:32
* @route '/signup'
*/
const ViewControllerbace5c65365b4f6926beb0e91b4ec296Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ViewControllerbace5c65365b4f6926beb0e91b4ec296.url(options),
    method: 'get',
})

/**
* @see \Illuminate\Routing\ViewController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/ViewController.php:32
* @route '/signup'
*/
ViewControllerbace5c65365b4f6926beb0e91b4ec296Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ViewControllerbace5c65365b4f6926beb0e91b4ec296.url(options),
    method: 'get',
})

/**
* @see \Illuminate\Routing\ViewController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/ViewController.php:32
* @route '/signup'
*/
ViewControllerbace5c65365b4f6926beb0e91b4ec296Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ViewControllerbace5c65365b4f6926beb0e91b4ec296.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

ViewControllerbace5c65365b4f6926beb0e91b4ec296.form = ViewControllerbace5c65365b4f6926beb0e91b4ec296Form
/**
* @see \Illuminate\Routing\ViewController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/ViewController.php:32
* @route '/terms'
*/
const ViewController619dc3a99425f668ea9cab64e6648cb4 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ViewController619dc3a99425f668ea9cab64e6648cb4.url(options),
    method: 'get',
})

ViewController619dc3a99425f668ea9cab64e6648cb4.definition = {
    methods: ["get","head"],
    url: '/terms',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Illuminate\Routing\ViewController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/ViewController.php:32
* @route '/terms'
*/
ViewController619dc3a99425f668ea9cab64e6648cb4.url = (options?: RouteQueryOptions) => {
    return ViewController619dc3a99425f668ea9cab64e6648cb4.definition.url + queryParams(options)
}

/**
* @see \Illuminate\Routing\ViewController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/ViewController.php:32
* @route '/terms'
*/
ViewController619dc3a99425f668ea9cab64e6648cb4.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ViewController619dc3a99425f668ea9cab64e6648cb4.url(options),
    method: 'get',
})

/**
* @see \Illuminate\Routing\ViewController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/ViewController.php:32
* @route '/terms'
*/
ViewController619dc3a99425f668ea9cab64e6648cb4.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: ViewController619dc3a99425f668ea9cab64e6648cb4.url(options),
    method: 'head',
})

/**
* @see \Illuminate\Routing\ViewController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/ViewController.php:32
* @route '/terms'
*/
const ViewController619dc3a99425f668ea9cab64e6648cb4Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ViewController619dc3a99425f668ea9cab64e6648cb4.url(options),
    method: 'get',
})

/**
* @see \Illuminate\Routing\ViewController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/ViewController.php:32
* @route '/terms'
*/
ViewController619dc3a99425f668ea9cab64e6648cb4Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ViewController619dc3a99425f668ea9cab64e6648cb4.url(options),
    method: 'get',
})

/**
* @see \Illuminate\Routing\ViewController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/ViewController.php:32
* @route '/terms'
*/
ViewController619dc3a99425f668ea9cab64e6648cb4Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ViewController619dc3a99425f668ea9cab64e6648cb4.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

ViewController619dc3a99425f668ea9cab64e6648cb4.form = ViewController619dc3a99425f668ea9cab64e6648cb4Form
/**
* @see \Illuminate\Routing\ViewController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/ViewController.php:32
* @route '/privacy'
*/
const ViewControllera2c058616aeb0c9393ca03a98bc05c02 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ViewControllera2c058616aeb0c9393ca03a98bc05c02.url(options),
    method: 'get',
})

ViewControllera2c058616aeb0c9393ca03a98bc05c02.definition = {
    methods: ["get","head"],
    url: '/privacy',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Illuminate\Routing\ViewController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/ViewController.php:32
* @route '/privacy'
*/
ViewControllera2c058616aeb0c9393ca03a98bc05c02.url = (options?: RouteQueryOptions) => {
    return ViewControllera2c058616aeb0c9393ca03a98bc05c02.definition.url + queryParams(options)
}

/**
* @see \Illuminate\Routing\ViewController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/ViewController.php:32
* @route '/privacy'
*/
ViewControllera2c058616aeb0c9393ca03a98bc05c02.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ViewControllera2c058616aeb0c9393ca03a98bc05c02.url(options),
    method: 'get',
})

/**
* @see \Illuminate\Routing\ViewController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/ViewController.php:32
* @route '/privacy'
*/
ViewControllera2c058616aeb0c9393ca03a98bc05c02.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: ViewControllera2c058616aeb0c9393ca03a98bc05c02.url(options),
    method: 'head',
})

/**
* @see \Illuminate\Routing\ViewController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/ViewController.php:32
* @route '/privacy'
*/
const ViewControllera2c058616aeb0c9393ca03a98bc05c02Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ViewControllera2c058616aeb0c9393ca03a98bc05c02.url(options),
    method: 'get',
})

/**
* @see \Illuminate\Routing\ViewController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/ViewController.php:32
* @route '/privacy'
*/
ViewControllera2c058616aeb0c9393ca03a98bc05c02Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ViewControllera2c058616aeb0c9393ca03a98bc05c02.url(options),
    method: 'get',
})

/**
* @see \Illuminate\Routing\ViewController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/ViewController.php:32
* @route '/privacy'
*/
ViewControllera2c058616aeb0c9393ca03a98bc05c02Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ViewControllera2c058616aeb0c9393ca03a98bc05c02.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

ViewControllera2c058616aeb0c9393ca03a98bc05c02.form = ViewControllera2c058616aeb0c9393ca03a98bc05c02Form
/**
* @see \Illuminate\Routing\ViewController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/ViewController.php:32
* @route '/settings/security'
*/
const ViewControllerff0bf73dc6d707afdea1fe4ef5ac93c0 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ViewControllerff0bf73dc6d707afdea1fe4ef5ac93c0.url(options),
    method: 'get',
})

ViewControllerff0bf73dc6d707afdea1fe4ef5ac93c0.definition = {
    methods: ["get","head"],
    url: '/settings/security',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Illuminate\Routing\ViewController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/ViewController.php:32
* @route '/settings/security'
*/
ViewControllerff0bf73dc6d707afdea1fe4ef5ac93c0.url = (options?: RouteQueryOptions) => {
    return ViewControllerff0bf73dc6d707afdea1fe4ef5ac93c0.definition.url + queryParams(options)
}

/**
* @see \Illuminate\Routing\ViewController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/ViewController.php:32
* @route '/settings/security'
*/
ViewControllerff0bf73dc6d707afdea1fe4ef5ac93c0.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ViewControllerff0bf73dc6d707afdea1fe4ef5ac93c0.url(options),
    method: 'get',
})

/**
* @see \Illuminate\Routing\ViewController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/ViewController.php:32
* @route '/settings/security'
*/
ViewControllerff0bf73dc6d707afdea1fe4ef5ac93c0.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: ViewControllerff0bf73dc6d707afdea1fe4ef5ac93c0.url(options),
    method: 'head',
})

/**
* @see \Illuminate\Routing\ViewController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/ViewController.php:32
* @route '/settings/security'
*/
const ViewControllerff0bf73dc6d707afdea1fe4ef5ac93c0Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ViewControllerff0bf73dc6d707afdea1fe4ef5ac93c0.url(options),
    method: 'get',
})

/**
* @see \Illuminate\Routing\ViewController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/ViewController.php:32
* @route '/settings/security'
*/
ViewControllerff0bf73dc6d707afdea1fe4ef5ac93c0Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ViewControllerff0bf73dc6d707afdea1fe4ef5ac93c0.url(options),
    method: 'get',
})

/**
* @see \Illuminate\Routing\ViewController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/ViewController.php:32
* @route '/settings/security'
*/
ViewControllerff0bf73dc6d707afdea1fe4ef5ac93c0Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ViewControllerff0bf73dc6d707afdea1fe4ef5ac93c0.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

ViewControllerff0bf73dc6d707afdea1fe4ef5ac93c0.form = ViewControllerff0bf73dc6d707afdea1fe4ef5ac93c0Form
/**
* @see \Illuminate\Routing\ViewController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/ViewController.php:32
* @route '/settings/appearance'
*/
const ViewControllere19ee86e9cf603ce1a59a1ec5d21dec5 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ViewControllere19ee86e9cf603ce1a59a1ec5d21dec5.url(options),
    method: 'get',
})

ViewControllere19ee86e9cf603ce1a59a1ec5d21dec5.definition = {
    methods: ["get","head"],
    url: '/settings/appearance',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Illuminate\Routing\ViewController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/ViewController.php:32
* @route '/settings/appearance'
*/
ViewControllere19ee86e9cf603ce1a59a1ec5d21dec5.url = (options?: RouteQueryOptions) => {
    return ViewControllere19ee86e9cf603ce1a59a1ec5d21dec5.definition.url + queryParams(options)
}

/**
* @see \Illuminate\Routing\ViewController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/ViewController.php:32
* @route '/settings/appearance'
*/
ViewControllere19ee86e9cf603ce1a59a1ec5d21dec5.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ViewControllere19ee86e9cf603ce1a59a1ec5d21dec5.url(options),
    method: 'get',
})

/**
* @see \Illuminate\Routing\ViewController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/ViewController.php:32
* @route '/settings/appearance'
*/
ViewControllere19ee86e9cf603ce1a59a1ec5d21dec5.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: ViewControllere19ee86e9cf603ce1a59a1ec5d21dec5.url(options),
    method: 'head',
})

/**
* @see \Illuminate\Routing\ViewController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/ViewController.php:32
* @route '/settings/appearance'
*/
const ViewControllere19ee86e9cf603ce1a59a1ec5d21dec5Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ViewControllere19ee86e9cf603ce1a59a1ec5d21dec5.url(options),
    method: 'get',
})

/**
* @see \Illuminate\Routing\ViewController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/ViewController.php:32
* @route '/settings/appearance'
*/
ViewControllere19ee86e9cf603ce1a59a1ec5d21dec5Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ViewControllere19ee86e9cf603ce1a59a1ec5d21dec5.url(options),
    method: 'get',
})

/**
* @see \Illuminate\Routing\ViewController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/ViewController.php:32
* @route '/settings/appearance'
*/
ViewControllere19ee86e9cf603ce1a59a1ec5d21dec5Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ViewControllere19ee86e9cf603ce1a59a1ec5d21dec5.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

ViewControllere19ee86e9cf603ce1a59a1ec5d21dec5.form = ViewControllere19ee86e9cf603ce1a59a1ec5d21dec5Form

/**
* Multiple routes resolve to \Illuminate\Routing\ViewController::ViewController, so this export is a
* dictionary keyed by URI rather than a callable, with the verbs prefixed where two routes share a URI.
* Call a specific route with `ViewController['<key>'](...)`, or import the route by name from your
* generated `routes/` directory.
*/
const ViewController = {
    '/signup': ViewControllerbace5c65365b4f6926beb0e91b4ec296,
    '/terms': ViewController619dc3a99425f668ea9cab64e6648cb4,
    '/privacy': ViewControllera2c058616aeb0c9393ca03a98bc05c02,
    '/settings/security': ViewControllerff0bf73dc6d707afdea1fe4ef5ac93c0,
    '/settings/appearance': ViewControllere19ee86e9cf603ce1a59a1ec5d21dec5,
}

export default ViewController