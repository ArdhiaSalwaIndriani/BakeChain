<header class="topbar">
    <a href="{{ route('customer.dashboard') }}" class="brand">BakeChain</a>

    <button
        class="customer-menu-toggle"
        type="button"
        aria-label="Buka menu"
        aria-expanded="false"
        aria-controls="customerNav"
    >
        ☰
    </button>

    <nav class="nav-links" id="customerNav">
        <a
            href="{{ route('customer.dashboard') }}"
            class="{{ request()->routeIs('customer.dashboard') ? 'active' : '' }}"
        >Dashboard</a>
        <a
            href="{{ route('customer.products') }}"
            class="{{ request()->routeIs('customer.products*') ? 'active' : '' }}"
        >Katalog Produk</a>
        <a
            href="{{ route('customer.cart') }}"
            class="{{ request()->routeIs('customer.cart*') ? 'active' : '' }}"
        >Keranjang</a>
        <a
            href="{{ route('customer.orders') }}"
            class="{{ request()->routeIs('customer.orders*') ? 'active' : '' }}"
        >Pesanan Saya</a>

        <form action="{{ route('logout') }}" method="POST" class="logout-form">
            @csrf
            <button type="submit" class="logout-btn">Keluar</button>
        </form>
    </nav>
</header>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const button = document.querySelector('.customer-menu-toggle');
        const nav = document.querySelector('#customerNav');

        if (button && nav) {
            button.addEventListener('click', function () {
                const isOpen = nav.classList.toggle('open');

                button.setAttribute('aria-expanded', String(isOpen));
                button.textContent = isOpen ? '×' : '☰';
            });

            nav.querySelectorAll('a').forEach(function (link) {
                link.addEventListener('click', function () {
                    nav.classList.remove('open');
                    button.setAttribute('aria-expanded', 'false');
                    button.textContent = '☰';
                });
            });
        }
    });
</script>