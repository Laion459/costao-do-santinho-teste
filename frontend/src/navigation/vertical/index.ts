// ** Type import
import { VerticalNavItemsType } from 'src/@core/layouts/types'

const navigation = (): VerticalNavItemsType => {
  return [
    {
      title: 'Início',
      path: '/home',
      icon: 'bx:home-circle'
    },
    {
      sectionTitle: 'Costão do Santinho'
    },
    {
      title: 'Categorias',
      path: '/categories',
      icon: 'bx:category'
    },
    {
      title: 'Produtos',
      path: '/products',
      icon: 'bx:package'
    },
    {
      path: '/acl',
      action: 'read',
      subject: 'acl-page',
      title: 'Access Control',
      icon: 'bx:shield'
    }
  ]
}

export default navigation
