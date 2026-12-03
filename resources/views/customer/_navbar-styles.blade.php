<style>
    .topbar {
        position: relative;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 20px;
        padding: 16px 5%;
        background: #fff;
        border-bottom: 1px solid #e6e9ef;
    }

    .brand {
        color: #a91d2a;
        font-size: 21px;
        font-weight: 700;
        text-decoration: none;
    }

    .customer-menu-toggle {
        display: none;
        width: 42px;
        height: 42px;
        border: 0;
        border-radius: 12px;
        background: #a91d2a;
        color: #fff;
        font-size: 22px;
        cursor: pointer;
    }

    .nav-links {
        display: flex;
        align-items: center;
        gap: 22px;
        flex-wrap: wrap;
    }

    .nav-links a {
        color: #554747;
        font-size: 13px;
        font-weight: 500;
        text-decoration: none;
    }

    .nav-links a:hover,
    .nav-links a.active {
        color: #a91d2a;
    }

    .logout-form {
        display: inline;
    }

    .logout-btn {
        padding: 9px 14px;
        border: 1px solid #a91d2a;
        border-radius: 12px;
        background: #a91d2a;
        color: #fff;
        font: inherit;
        font-size: 14px;
        cursor: pointer;
    }

    @media (max-width: 700px) {
        .topbar {
            flex-direction: row;
            align-items: center;
            padding: 12px 5%;
        }

        .customer-menu-toggle {
            display: block;
            order: 3;
        }

        .nav-links {
            position: absolute;
            top: calc(100% + 1px);
            left: 0;
            right: 0;
            z-index: 100;
            display: none;
            align-items: stretch;
            flex-direction: column;
            gap: 0;
            padding: 16px 5%;
            background: #fff;
            border-bottom: 1px solid #e6e9ef;
            box-shadow: 0 12px 24px #0000000d;
        }

        .nav-links.open {
            display: flex;
        }

        .nav-links a,
        .nav-links .logout-btn {
            padding: 12px 0;
        }
    }
</style>