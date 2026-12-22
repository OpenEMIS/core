angular.module('alert.svc', [])
.service('AlertSvc', ['$http', '$q', function($http, $q) {
    //POCOR-9962[START] cache translated alert messages per tab, keyed by language + message
    // Cleared at login (OpenEmis/templates/Element/login.php). Phase 1 only: remove when the
    // full-translation-list endpoint ships (phase 2).
    var CACHE_PREFIX = 'oe.alertTr.';
    var CACHE_TTL = 12 * 60 * 60 * 1000; // 12 hours

    function cacheKey(message) {
        // <html lang> is System.language, the same session value the translate endpoint uses.
        var lang = document.documentElement ? document.documentElement.getAttribute('lang') : '';
        return lang ? CACHE_PREFIX + lang + '|' + message : null;
    }

    function readCache(key) {
        if (key === null) {
            return null;
        }
        try {
            var raw = window.sessionStorage.getItem(key);
            if (raw) {
                var entry = JSON.parse(raw);
                if (entry && angular.isString(entry.v) && entry.v !== '' && (Date.now() - entry.t) < CACHE_TTL) {
                    return entry.v;
                }
                window.sessionStorage.removeItem(key);
            }
        } catch (e) {
            // storage disabled, full or corrupt entry: behave as a cache miss
        }
        return null;
    }

    function writeCache(key, text) {
        if (key === null) {
            return;
        }
        try {
            window.sessionStorage.setItem(key, JSON.stringify({t: Date.now(), v: text}));
        } catch (e) {
            // storage disabled or full: skip caching
        }
    }
    //POCOR-9962[END]

    return {
        getMessage: function(scope, message, args) {
            if (!angular.isString(message)) {
                scope.class = 'alert-danger';
                message = 'An unexpected error has been encounted. Please contact the administrator for assistance.';
            }

            var url = angular.baseUrl + '/Translations/translate';
            if (args == undefined) {
                args = [];
            }

            //POCOR-9962: serve from cache when possible; $q keeps the update async and inside a digest, like $http
            var key = cacheKey(message);
            var cached = readCache(key);
            var request = (cached !== null)
                ? $q.when({data: {translated_text: cached}})
                : $http.post(url, {text: message});

            request.then(function(response) {
                var translated = (response && response.data) ? response.data.translated_text : null;
                if (!angular.isString(translated) || translated === '') {
                    // failed/empty response (e.g. session expired returns HTML): show original, don't cache
                    scope.message = message;
                    return;
                }
                if (cached === null) {
                    writeCache(key, translated);
                }
                for (var i=0; i < args.length; i++ ) {
                    translated = translated.replace( /%s/, args[i] );
                }
                scope.message = translated;
            }, function(error) {
                scope.message = message;
            });
        },

        success: function(scope, message, args) {
            scope.class = 'alert-success';
            this.getMessage(scope, message, args);
        },

        error: function(scope, message, args) {
            scope.class = 'alert-danger';
            this.getMessage(scope, message, args);
        },

        warning: function(scope, message, args) {
            scope.class = 'alert-warning';
            this.getMessage(scope, message, args);
        },

        info: function(scope, message, args) {
            scope.class = 'alert-info';
            this.getMessage(scope, message, args);
        },

        reset: function(scope) {
            scope.class = '';
            scope.message = null;
        }
    }
}]);
