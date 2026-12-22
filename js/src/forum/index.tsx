import app from 'flarum/forum/app';
import { extend } from 'flarum/common/extend';
import User from 'flarum/common/models/User';
import RankBadge from './components/RankBadge';

app.initializers.add('datlechin-traditional-rank-icons', () => {
  extend(User.prototype, 'badges', function (items) {
    (this.groups() || []).forEach((group) => {
      const key = `group${group?.id()}`;

      if (group && items.has(key)) {
        items.setContent(key, <RankBadge group={group} />);
      }
    });
  });
});
