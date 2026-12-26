<x-error-page title="Accès refusé">{{ $exception->getMessage() ?: 'Votre rôle ne donne pas accès à cette page.' }}</x-error-page>
