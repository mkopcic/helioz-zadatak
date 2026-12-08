import { useCallback, useEffect, useState } from 'react';
import { listPeople } from './api';

/**
 * Loads all people from the API. Call `reload()` after every create, update or delete,
 * so the list and the tree always show the current data.
 */
export function usePeople() {
    const [people, setPeople] = useState([]);
    const [isLoading, setIsLoading] = useState(true);
    const [error, setError] = useState(null);
    const [reloadCount, setReloadCount] = useState(0);

    useEffect(() => {
        const controller = new AbortController();

        setIsLoading(true);
        setError(null);

        listPeople(controller.signal)
            .then(setPeople)
            .catch((loadError) => {
                if (loadError.name !== 'AbortError') {
                    setError(loadError);
                }
            })
            .finally(() => {
                if (!controller.signal.aborted) {
                    setIsLoading(false);
                }
            });

        return () => controller.abort();
    }, [reloadCount]);

    const reload = useCallback(() => setReloadCount((count) => count + 1), []);

    return { people, isLoading, error, reload };
}
