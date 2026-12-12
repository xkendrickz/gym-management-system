package com.example.gymmanagement.ui

import androidx.lifecycle.LiveData
import androidx.lifecycle.MutableLiveData
import com.example.gymmanagement.models.ListResponse
import retrofit2.Response

/**
 * A list read 50 rows at a time (NFR-PRF-01): [refresh] loads the first
 * page and [loadMore] appends the next one until the last page.
 */
abstract class PagedViewModel<T> : BaseViewModel() {
    private val _items = MutableLiveData<List<T>>(emptyList())
    val items: LiveData<List<T>> = _items

    private var page = 0
    private var lastPage = 1
    private var busy = false
    private var started = false

    protected abstract suspend fun fetch(page: Int): Response<ListResponse<T>>

    /** Loads the first page once, e.g. when the screen opens. */
    fun start() {
        if (started) return
        started = true
        refresh()
    }

    fun refresh() {
        if (busy) return
        page = 0
        lastPage = 1
        _items.value = emptyList()
        loadMore()
    }

    fun loadMore() {
        if (busy || page >= lastPage) return
        busy = true
        call("Gagal memuat data.", { fetch(page + 1) }, onDone = { busy = false }) { body ->
            page = body.meta?.page ?: (page + 1)
            lastPage = body.meta?.last_page ?: page
            _items.value = (_items.value ?: emptyList()) + body.data
        }
    }
}
